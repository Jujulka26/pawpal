import 'package:flutter/material.dart';
import 'package:pawpal/shared/api.dart';
import 'package:pawpal/models/user.dart';
import 'package:pawpal/screens/mainscreen.dart';
import 'loginscreen.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  late double screenHeight, screenWidth;
  String? error;

  @override
  void initState() {
    super.initState();
    checkSession();
  }

  Future<void> checkSession() async {
    setState(() => error = null);
    final User? user;
    try {
      final results = await Future.wait([
        Api.savedUser(),
        Future<User?>.delayed(const Duration(seconds: 2)),
      ]);
      user = results.first;
    } on ApiException catch (e) {
      if (mounted) setState(() => error = e.message);
      return;
    }

    if (!mounted) return;
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (_) =>
            user == null ? const LoginScreen() : MainScreen(user: user),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    screenHeight = MediaQuery.of(context).size.height;
    screenWidth = MediaQuery.of(context).size.width;
    if (screenWidth > 600) {
      screenWidth = 600;
    } else {
      screenWidth = screenWidth;
    }
    return Scaffold(
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            SizedBox(
              height: 200,
              width: 200,
              child: Image.asset('assets/images/pawpal.png'),
            ),
            const SizedBox(height: 20),
            const Text(
              'Welcome to PawPal',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w600,
                color: Colors.deepOrange,
              ),
            ),
            const SizedBox(height: 20),
            if (error == null)
              SizedBox(
                width: screenWidth * 0.6,
                child: LinearProgressIndicator(
                  minHeight: 10,
                  borderRadius: BorderRadius.circular(8),
                ),
              )
            else ...[
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 24),
                child: Text(error!, textAlign: TextAlign.center),
              ),
              const SizedBox(height: 10),
              ElevatedButton(
                onPressed: checkSession,
                child: const Text('Try again'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
