class MyConfig {
  // To use your own server:
  // flutter run --dart-define=API_BASE=http://192.168.1.10
  static const String baseUrl = String.fromEnvironment(
    'API_BASE',
    defaultValue: 'https://canorcannot.com/junjeang',
  );
}
