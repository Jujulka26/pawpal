import 'package:flutter/material.dart';
import 'package:pawpal/screens/splashscreen.dart';
import 'package:pawpal/shared/api.dart';
import 'package:pawpal/shared/helpers.dart';

final _navigatorKey = GlobalKey<NavigatorState>();

void main() {
  runApp(const MainApp());
}

class MainApp extends StatefulWidget {
  const MainApp({super.key});

  @override
  State<MainApp> createState() => _MainAppState();
}

class _MainAppState extends State<MainApp> {
  @override
  void initState() {
    super.initState();
    Api.onSessionExpired = () {
      final navigator = _navigatorKey.currentState;
      if (navigator != null) goToLogin(navigator);
    };
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'PawPal',
      navigatorKey: _navigatorKey,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: Colors.deepOrange),
        appBarTheme: AppBarTheme(
          backgroundColor: Colors.deepOrange,
          foregroundColor: Colors.white,
        ),
      ),
      home: const SplashScreen(),
    );
  }
}
