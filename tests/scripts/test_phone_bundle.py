"""Policy checks for the local, network-free identifier converter."""
import csv
import importlib.util
import io
import json
from pathlib import Path
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location('phone_bundle', ROOT / 'scripts/catalog/build-phone-bundle.py')
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)


class PhoneBundleTests(unittest.TestCase):
    def test_applies_verified_model_codes_without_inventing_a_typo_alias(self):
        entries = [{'slug': 'tecno-camon-17', 'source': MODULE.ANDROID_SOURCE, 'verified_at': '2026-11-16', 'key_specs': {'model codes': 'TECNO CG6j'}, 'aliases': ['CAMON17']}]
        self.assertEqual([], MODULE.apply_verified_codes(entries, '2026-11-16'))
        applied = MODULE.apply_verified_codes(entries, '2026-11-17')
        self.assertEqual(1, len(applied))
        self.assertEqual('TECNO CG6 / TECNO CG6j', entries[0]['key_specs']['model codes'])
        self.assertNotIn('CJ6', json.dumps(entries))
        original = json.dumps(entries)
        MODULE.apply_verified_codes(entries, '2026-11-17')
        self.assertEqual(original, json.dumps(entries))

    def test_normalizes_identifiers_without_merging_radio_or_generation_variants(self):
        self.assertEqual(MODULE.identity('Samsung', 'Galaxy Grand Neo+'), MODULE.identity('Samsung', 'Galaxy Grand Neo Plus'))
        self.assertNotEqual(MODULE.identity('Samsung', 'Galaxy A15 LTE'), MODULE.identity('Samsung', 'Galaxy A15 5G'))
        self.assertNotEqual(MODULE.identity('Apple', 'iPhone SE (2nd generation)'), MODULE.identity('Apple', 'iPhone SE (3rd generation)'))

    def test_keeps_real_codes_and_starter_facts_while_excluding_non_phones(self):
        rows = [
            ['Samsung', 'Galaxy Note 10.1', 'tablet', 'GT-N8000'],
            ['Samsung', 'Galaxy Note Pro', 'tablet', 'SM-P900'],
            ['Samsung', 'Galaxy W', 'tablet', 'SM-T255S'],
            ['Samsung', 'Galaxy Y TV', 'phone', 'GT-S5367'],
            ['Samsung', 'Galaxy A15', 'phone', 'SM-A155F'],
            ['Infinix', 'HOT 40i', 'phone', 'X6528'],
            ['Infinix', 'INBook Y3', 'laptop', 'INBook'],
            ['Tecno', 'SPARK 20', 'phone', 'KJ5'],
            ['Tecno', 'MEGAPAD 10', 'tablet', 'T1001'],
            ['Tecno', 'N9', 'tablet', 'N9'],
            ['Itel', 'A70', 'phone', 'A665L'],
            ['Itel', 'VistaTab 10', 'tablet', 'P10001L'],
            ['Samsung', '', 'unknown', 'UNKNOWN'],
        ]
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            output = io.StringIO()
            writer = csv.writer(output)
            writer.writerow(['Retail Branding', 'Marketing Name', 'Device', 'Model'])
            writer.writerows(rows)
            (root / 'android.csv').write_bytes(output.getvalue().encode('utf-16'))
            # Synthetic parser fixtures are isolated from the shipped bundle.
            apple = ''.join(f'<h2>iPhone Test {i}</h2><p>Year introduced: 2020</p><p>Model numbers: A{i+1000}</p>' for i in range(25))
            (root / 'iphone.html').write_text(apple)
            starter = {'version': 1, 'entries': [{'slug': 'original', 'make': 'Samsung', 'model': 'Galaxy A15 LTE', 'source': 'Reviewed OEM', 'key_specs': {'display': 'Reviewed'}}]}
            (root / 'starter.json').write_text(json.dumps(starter))
            bundle = MODULE.build(root / 'android.csv', root / 'iphone.html', root / 'starter.json', '2026-11-16')
            models = {row['model']: row for row in bundle['entries']}
            self.assertNotIn('Galaxy Note 10.1', models)
            self.assertNotIn('Galaxy Note Pro', models)
            self.assertNotIn('Galaxy W', models)
            self.assertIn('Galaxy Y TV', models)
            self.assertNotIn('MEGAPAD 10', models)
            self.assertNotIn('N9', models)
            self.assertNotIn('INBook Y3', models)
            self.assertNotIn('VistaTab 10', models)
            self.assertTrue(models['Galaxy A15 LTE']['source'].startswith('Reviewed OEM'))
            self.assertEqual('Reviewed', models['Galaxy A15 LTE']['key_specs']['display'])
            self.assertEqual('SM-A155F', models['Galaxy A15 LTE']['key_specs']['model codes'])
            self.assertEqual('X6528', models['HOT 40i']['key_specs']['model codes'])
            self.assertEqual('KJ5', models['SPARK 20']['key_specs']['model codes'])
            self.assertEqual('A665L', models['A70']['key_specs']['model codes'])
            self.assertEqual('2020', models['iPhone Test 1']['key_specs']['introduced'])
            self.assertEqual([], models['HOT 40i']['images'])

    def test_rejects_a_changed_source_schema(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            (root / 'android.csv').write_text('Unexpected,Columns\n1,2\n')
            (root / 'iphone.html').write_text('<html></html>')
            (root / 'starter.json').write_text('{"version":1,"entries":[]}')
            with self.assertRaisesRegex(ValueError, 'columns changed'):
                MODULE.build(root / 'android.csv', root / 'iphone.html', root / 'starter.json', '2026-11-16')


if __name__ == '__main__':
    unittest.main()
