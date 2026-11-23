<dialog id="repair-smart-install" data-install-help class="app-install-dialog" aria-labelledby="install-heading" aria-describedby="install-description">
    <div class="app-install-layout">
        <button type="button" data-install-close class="app-install-dismiss" aria-label="Close install guide">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
        </button>
        <div class="app-install-intro">
            <span class="app-install-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H4v5m12-5h4v5M4 16v5h4m12-5v5h-4"/><path d="m13 7-5 6h4l-1 5 6-7h-4l1-4Z"/></svg></span>
            <p class="app-install-eyebrow">REPAIR SMART · STAFF APP</p>
            <h2 id="install-heading">Your counter,<br><em>one tap away.</em></h2>
            <p id="install-description">Keep Repair Smart on your home screen for a quicker start to the workday.</p>
            <div class="app-install-benefits"><span>Quick access</span><span>Offline counter</span></div>
        </div>
        <div class="app-install-instructions">
            <div class="app-install-platforms" role="group" aria-label="Choose your device">
                <button type="button" data-install-platform="android" aria-controls="install-steps-android" aria-pressed="true">Android</button>
                <button type="button" data-install-platform="ios" aria-controls="install-steps-ios" aria-pressed="false">iPhone / iPad</button>
                <button type="button" data-install-platform="desktop" aria-controls="install-steps-desktop" aria-pressed="false">Computer</button>
            </div>
            <div id="install-steps-android" data-install-steps="android" class="app-install-steps">
                <p class="app-install-browser">In Android Chrome</p>
                <ol>
                    <li><strong>Open the browser menu</strong><span>Tap the three dots <b aria-label="menu">⋮</b> in Chrome.</span></li>
                    <li><strong>Add to Home screen</strong><span>Choose <b>Install</b> if Chrome offers it, then open Repair Smart.</span></li>
                </ol>
            </div>
            <div id="install-steps-ios" data-install-steps="ios" class="app-install-steps" hidden>
                <p class="app-install-browser">In iPhone / iPad Safari</p>
                <ol>
                    <li><strong>Open this page in Safari</strong><span>Tap the <b>Share</b> button in the browser.</span></li>
                    <li><strong>Add to Home Screen</strong><span>Scroll down to choose <b>Add to Home Screen</b>, tap <b>Add</b>, then open Repair Smart.</span></li>
                </ol>
            </div>
            <div id="install-steps-desktop" data-install-steps="desktop" class="app-install-steps" hidden>
                <p class="app-install-browser">In Chrome or Microsoft Edge</p>
                <ol>
                    <li><strong>Find the install option</strong><span>Look near the address bar or in the browser menu.</span></li>
                    <li><strong>Install Repair Smart</strong><span>Confirm <b>Install</b> to open your counter in its own window.</span></li>
                </ol>
            </div>
            <p class="app-install-note">Use your existing staff sign-in. Open your branch online first to prepare offline use.</p>
            <p data-install-feedback role="status" aria-live="polite" class="app-install-feedback"></p>
            <button type="button" data-install-native hidden class="app-install-primary">Install Repair Smart</button>
            <button type="button" data-install-close class="app-install-done">Done</button>
            <p class="app-install-footnote">No install option? You can keep working in your browser.</p>
        </div>
    </div>
</dialog>
