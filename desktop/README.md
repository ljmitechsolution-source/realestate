# Windows Desktop Packaging

The PHP application is not itself an EXE. Package it in a secure desktop shell only after the web application is deployed over HTTPS.

## Electron option

1. Install Node.js LTS.
2. Initialize an Electron project in this directory.
3. Load `https://your-domain.example/Real Estate POS/public/login.php`.
4. Configure the application icon with `assets/icon.ico`.
5. Use Electron Builder or Forge to produce `TricoreRealEstatePOS.exe`.
6. Configure update channels with signed packages.
7. Never package database credentials or PHP source secrets into the EXE.

## Tauri option

Tauri can load the hosted web application while providing a smaller native shell. Configure HTTPS, CSP, signing, and update endpoints before distribution.
