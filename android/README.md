# Android Packaging

The PHP application is not automatically an APK. It must be deployed on HTTPS and wrapped with Capacitor or Android WebView.

## Capacitor option

1. Install Node.js LTS and Android Studio.
2. Initialize a Capacitor project in this directory.
3. Set the server URL to the production login page.
4. Configure `android/app/src/main/res` icons and splash assets.
5. Enable camera and file-upload permissions only where required.
6. Build and sign a release AAB or APK.
7. Test PWA service workers, secure cookies, uploads, and offline behavior on Android.
