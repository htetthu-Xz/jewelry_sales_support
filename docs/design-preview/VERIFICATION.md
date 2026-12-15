# Design preview verification

- The preview is a self-contained static HTML file with inline CSS and JavaScript. Its form handler prevents submission and displays a clearly labeled mock error; it does not send credentials.
- The local `file:` URL was rejected by browser policy. After explicit authorization to use loopback, the preview was served from `127.0.0.1` with PHP's built-in server and opened in the Codex in-app browser.
- At desktop width, both screens rendered; English/Myanmar switching worked; submitting the demo form showed the labeled error and focused the alert. Tab navigation reached the language control with a visible focus outline.
- At 390 × 844, sign-in stacked into one column, the Myanmar sign-in and empty dashboard text rendered, and the dashboard navigation drawer opened. No sales metrics or charts appeared.
- Desktop and phone screenshots were displayed for review in the browser tool, but that interface did not expose a way to save PNGs in this folder. The temporary server was stopped after verification.
