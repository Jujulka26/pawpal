import 'package:flutter/material.dart';
import 'package:pawpal/models/user.dart';
import 'package:pawpal/screens/loginscreen.dart';

bool isGuest(User? user) => user?.userId == null || user!.userId == '0';

/// The first letter of a name, for when there is no profile photo.
String initialOf(String? name) {
  final text = (name ?? '').trim();
  return text.isEmpty ? '' : text.characters.first.toUpperCase();
}

void showMessage(BuildContext context, String text, {bool success = false}) {
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(
      content: Text(text),
      backgroundColor: success ? Colors.green : Colors.red,
    ),
  );
}

void goToLogin(NavigatorState navigator) {
  navigator.pushAndRemoveUntil(
    MaterialPageRoute(builder: (context) => const LoginScreen()),
    (route) => false,
  );
}

void showLoginRequiredDialog(BuildContext context) {
  final navigator = Navigator.of(context);
  showDialog(
    context: context,
    builder: (context) {
      return AlertDialog(
        title: const Text('Login Required'),
        content: const Text('You need to be logged in to perform this action.'),
        actions: [
          TextButton(
            child: const Text('Cancel'),
            onPressed: () => Navigator.pop(context),
          ),
          TextButton(
            child: const Text('Login'),
            onPressed: () => goToLogin(navigator),
          ),
        ],
      );
    },
  );
}
