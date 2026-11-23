#!/usr/bin/env python3
"""Build a reviewable local bundle from public identifier lists, never photos/spec prose.

No network requests and no database writes. Import the output through catalog:import.
"""
import argparse
import csv
from datetime import date
import hashlib
from html.parser import HTMLParser
import io
import json
from pathlib import Path
import re
import unicodedata

ANDROID_SOURCE = 'https://storage.googleapis.com/play_public/supported_devices.csv'
APPLE_SOURCE = 'https://support.apple.com/en-us/108044'
BRANDS = {'samsung': 'Samsung', 'infinix': 'Infinix', 'tecno': 'TECNO', 'itel': 'itel'}
CURATION_FILE = Path(__file__).resolve().parents[2] / 'database/catalog/phone-focus/model-code-curation.json'
PHONE_FAMILIES = {
    'Samsung': r'^Galaxy\s*(?:[ASJMFCE]\d|Note\b|Z\s*(?:TriFold|Fold|Flip)|Fold\b|Flip\b|XCover|On\d|Grand|Core|Ace|Star|Young|Pocket|Alpha|Express|Mega|Nexus|Beam|Round|Trend|Y\b|Music|W\b|V\b|A\s*Quantum)',
    'Infinix': r'^(?:HOT|NOTE|SMART|ZERO|GT|S[2-9](?:\b|\s)|Race|SURF|ALPHA)',
    'TECNO': r'^(?:PHANTOM|CAMON|POVA|SPARK|POP|POUVOIR|C[5789]\b|F[12]\b|L[589]\b|W[1-5]\b)',
    'itel': r'^(?:[ASP]\d|RS\d|VISION|POWER|CITY|SUPER)',
}


def clean(value):
    return re.sub(r'\s+', ' ', unicodedata.normalize('NFKC', value).replace('™', '').replace('®', '')).strip()


def identity(make, model):
    return make.casefold(), re.sub(r'[^a-z0-9]', '', model.casefold().replace('+', 'plus'))


def slug(make, model):
    value = re.sub(r'\+', ' plus ', make + ' ' + model)
    return re.sub(r'[^a-z0-9]+', '-', value.casefold()).strip('-')


def normalize_name(make, value, code):
    name = clean(value)
    name = re.sub(r'^' + re.escape(make) + r'[\s_-]*', '', name, flags=re.I)
    name = re.sub(r'^GALAXY\s*', 'Galaxy ', name, flags=re.I) if make == 'Samsung' else name
    for family in ('CAMON', 'SPARK', 'POVA', 'PHANTOM', 'POP', 'POUVOIR', 'HOT', 'NOTE', 'SMART', 'ZERO', 'GT', 'VISION', 'POWER', 'CITY', 'SUPER'):
        name = re.sub(r'^' + family + r'\s*', family + ' ', name, flags=re.I)
    name = re.sub(r'(?<=\d)(?=Pro|Plus|Lite|Play|Air|Ultra|Premier)', ' ', name, flags=re.I)
    # Explicitly sourced LTE families in the original reviewed starter. Do not
    # coalesce LTE/5G, Pro/Plus, SE generations, or year-specific families.
    if make == 'Samsung' and re.fullmatch(r'Galaxy A1[45]', name, re.I) and re.match(r'SM-A1[45]5', code, re.I):
        name += ' LTE'
    return clean(name)


class IPhoneSections(HTMLParser):
    def __init__(self):
        super().__init__()
        self.sections = []
        self.heading = None
        self.in_heading = False
        self.parts = []
        self.text = []
        self.ignored = 0

    def handle_starttag(self, tag, attrs):
        if tag in ('script', 'style'):
            self.ignored += 1
        if tag == 'h2':
            self.finish_section()
            self.in_heading = True
            self.parts = []
        if tag in ('p', 'br', 'li', 'div'):
            self.text.append('\n')

    def handle_endtag(self, tag):
        if tag in ('script', 'style'):
            self.ignored = max(0, self.ignored - 1)
        if tag == 'h2':
            self.in_heading = False
            self.heading = clean(''.join(self.parts))
        if tag in ('p', 'br', 'li', 'div'):
            self.text.append('\n')

    def handle_data(self, value):
        if self.ignored:
            return
        if self.in_heading:
            self.parts.append(value)
        elif self.heading:
            self.text.append(value)

    def finish_section(self):
        if self.heading and self.heading.startswith('iPhone'):
            self.sections.append((self.heading, ''.join(self.text)))
        self.heading = None
        self.text = []


def read_source(path, limit):
    with Path(path).open('rb') as source:
        body = source.read(limit + 1)
    if len(body) > limit:
        raise ValueError(f'{path}: source exceeds {limit} bytes')
    return body


def apply_verified_codes(entries, verified_on):
    """Apply explicit OEM facts without changing device/customer snapshots."""
    curation = json.loads(CURATION_FILE.read_text())
    by_slug = {entry['slug']: entry for entry in entries}
    applied = []
    for correction in curation['entries']:
        date.fromisoformat(correction['verified_at'])
        if correction['verified_at'] > verified_on or correction['slug'] not in by_slug:
            continue
        entry = by_slug[correction['slug']]
        codes = entry['key_specs'].get('model codes', '').split(' / ')
        codes = sorted(set(filter(None, codes + correction['codes'])), key=str.casefold)
        entry['key_specs']['model codes'] = ' / '.join(codes)
        entry['aliases'] = list(dict.fromkeys(entry.get('aliases', []) + correction['codes']))[:20]
        if correction['source'] not in entry['source']:
            entry['source'] += ' | supplemental model codes: ' + correction['source']
        entry['verified_at'] = max(entry.get('verified_at', ''), correction['verified_at'])
        applied.append({'slug': correction['slug'], 'source': correction['source'], 'verified_at': correction['verified_at']})
    return applied


def build(android_csv, iphone_html, starter, verified_on):
    date.fromisoformat(verified_on)
    android = read_source(android_csv, 10_000_000)
    apple = read_source(iphone_html, 2_000_000)
    base = json.loads(Path(starter).read_text())
    entries = {identity(row['make'], row['model']): row for row in base['entries']}
    protected = set(entries)
    encoding = 'utf-16' if android.startswith((b'\xff\xfe', b'\xfe\xff')) else 'utf-8-sig'
    reader = csv.DictReader(io.StringIO(android.decode(encoding)))
    required = {'Retail Branding', 'Marketing Name', 'Device', 'Model'}
    if not required.issubset(reader.fieldnames or []):
        raise ValueError('Android CSV columns changed; review the parser before continuing')
    groups = {}
    skipped = {}
    for index, row in enumerate(reader):
        if index > 100_000:
            raise ValueError('Android source exceeds row limit')
        make = BRANDS.get(clean(row['Retail Branding']).casefold())
        if not make:
            continue
        model = normalize_name(make, row['Marketing Name'], clean(row['Model']))
        non_phone = re.search(r'tab|pad|book|watch|camera|television|android.?tv|\b(?:8\.0|10\.1|12\.2)\b', model, re.I)
        # Samsung sold real Galaxy phones with a TV tuner. Their phone model
        # codes distinguish those from an Infinix television named SMART TV.
        if make != 'Samsung' and re.search(r'\bTV\b', model, re.I):
            non_phone = True
        if make == 'Samsung' and re.match(r'^(?:SM-[TPX]|GT-P)', clean(row['Model']), re.I):
            non_phone = True
        if not model or non_phone or not re.match(PHONE_FAMILIES[make], model, re.I) or len(model) > 40:
            reason = 'unclassified, non-phone, empty or overlong marketing name'
            skipped[reason] = skipped.get(reason, 0) + 1
            continue
        key = identity(make, model)
        group = groups.setdefault(key, {'make': make, 'model': model, 'codes': set(), 'aliases': set()})
        group['aliases'].add(clean(row['Marketing Name']))
        code = clean(row['Model'])
        if code and len(code) <= 80:
            group['codes'].add(code)
    for key, group in sorted(groups.items()):
        codes = sorted(group['codes'], key=str.casefold)
        specs = {'model codes': ' / '.join(codes)}
        if len(json.dumps(specs, ensure_ascii=False).encode()) > 4000:
            raise ValueError(f'Model-code list too large; curate {group["model"]} separately')
        aliases = [re.sub(r'\s+', '', group['model'])] + codes + sorted(group['aliases'])
        if key in protected:
            entry = entries[key]
            entry['key_specs'] = {**entry['key_specs'], **specs}
            entry['aliases'] = list(dict.fromkeys(entry.get('aliases', []) + aliases))[:20]
            entry['source'] += ' | model codes: ' + ANDROID_SOURCE
            continue
        entries[key] = {
            'slug': slug(group['make'], group['model']), 'device_type': 'phone',
            'make': group['make'], 'model': group['model'], 'variant': None,
            'aliases': list(dict.fromkeys(a for a in aliases if len(a) <= 80))[:20],
            'key_specs': specs, 'source': ANDROID_SOURCE, 'verified_at': verified_on, 'images': [],
        }
    parser = IPhoneSections()
    parser.feed(apple.decode('utf-8'))
    parser.finish_section()
    if len(parser.sections) < 25:
        raise ValueError('Apple model sections missing or changed; review before importing')
    for model, text in parser.sections:
        model = clean(model)
        if len(model) > 40:
            raise ValueError(f'Apple model exceeds intake snapshot bound: {model}')
        key = identity('Apple', model)
        codes = list(dict.fromkeys(re.findall(r'\bA\d{4}\b', text)))
        if key in protected:
            entry = entries[key]
            entry['aliases'] = list(dict.fromkeys(entry.get('aliases', []) + codes))[:20]
            if codes:
                entry['key_specs'] = {**entry['key_specs'], 'model codes': ' / '.join(codes)}
                entry['source'] += ' | model codes: ' + APPLE_SOURCE
            continue
        year = re.search(r'Year introduced:\s*(\d{4})', text)
        specs = {}
        if year:
            specs['introduced'] = year.group(1)
        if codes:
            specs['model codes'] = ' / '.join(codes)
        entries[key] = {
            'slug': slug('Apple', model), 'device_type': 'phone', 'make': 'Apple', 'model': model,
            'variant': None, 'aliases': [model.replace(' ', '')] + codes[:19],
            'key_specs': specs, 'source': APPLE_SOURCE, 'verified_at': verified_on, 'images': [],
        }
    values = sorted(entries.values(), key=lambda row: (row['make'].casefold(), row['model'].casefold()))
    curated = apply_verified_codes(values, verified_on)
    slugs = [row['slug'] for row in values]
    if len(set(slugs)) != len(slugs):
        collisions = {s: [row['model'] for row in values if row['slug'] == s] for s in set(slugs) if slugs.count(s) > 1}
        raise ValueError(f'Slug collision; do not silently merge different models: {collisions}')
    counts = {}
    for row in values:
        counts[row['make']] = counts.get(row['make'], 0) + 1
    return {
        'version': 1,
        'provenance': {
            'verified_on': verified_on,
            'android_source': ANDROID_SOURCE, 'android_sha256': hashlib.sha256(android).hexdigest(),
            'iphone_source': APPLE_SOURCE, 'iphone_sha256': hashlib.sha256(apple).hexdigest(),
            'coverage': 'Recognizable phone families in the checked sources; not every phone ever made. Preserves starter specifications and enriches source-linked identifiers.',
            'excluded_android_rows': skipped, 'counts_by_make': counts,
            'spec_scope': 'Identifier facts only for expanded rows. No RAM, battery, screen or parts compatibility inferred.',
            'model_code_curation': curated,
            'model_code_curation_sha256': hashlib.sha256(CURATION_FILE.read_bytes()).hexdigest(),
        },
        'entries': values,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--android-csv', required=True)
    parser.add_argument('--iphone-html', required=True)
    parser.add_argument('--starter', default='database/catalog/starter/catalog.json')
    parser.add_argument('--verified-on', required=True)
    parser.add_argument('--output', required=True)
    args = parser.parse_args()
    bundle = build(args.android_csv, args.iphone_html, args.starter, args.verified_on)
    Path(args.output).write_text(json.dumps(bundle, indent=2, ensure_ascii=False) + '\n')
    print(json.dumps({'entries': len(bundle['entries']), **bundle['provenance']}, indent=2))


if __name__ == '__main__':
    main()
