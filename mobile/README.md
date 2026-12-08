# Mobile client API configuration

Use `http://10.0.2.2:8081/api/v1` from the Android emulator. A physical phone
must use the development computer's LAN IPv4 address, for example
`http://192.168.1.20:8081/api/v1`, while both devices are on the same Wi-Fi.
Run Laravel with `php artisan serve --host=0.0.0.0 --port=8081` and allow the
port through the computer's firewall when testing on a phone.

Android blocks cleartext HTTP by default. For local development only, set
`android:usesCleartextTraffic="true"` on the `<application>` element in
`android/app/src/main/AndroidManifest.xml`. Do not use this setting for a
production build; configure HTTPS there instead.

The Flutter application and its Android manifest have not been scaffolded in
this repository, so this is an implementation note for the Flutter developer.
