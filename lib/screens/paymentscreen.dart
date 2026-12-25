import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:pawpal/models/pet.dart';
import 'package:pawpal/shared/api.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

class PaymentPage extends StatefulWidget {
  final Pet pet;
  final int credits; // in cents
  const PaymentPage({super.key, required this.pet, required this.credits});

  @override
  State<PaymentPage> createState() => _PaymentPageState();
}

class _PaymentPageState extends State<PaymentPage> {
  WebViewController? _webcontroller;
  Uri? _paymentUrl;
  String? _error;

  @override
  void initState() {
    super.initState();
    _openPayment();
  }

  // The server creates the bill for the logged-in user and returns its page.
  Future<void> _openPayment() async {
    try {
      final answer = await Api.post('payment.php', {
        'pet_id': widget.pet.petId ?? '',
        'amount': widget.credits.toString(),
      });
      if (!mounted) return;
      setState(() {
        _paymentUrl = Uri.parse(answer['url'].toString());
        if (!kIsWeb) {
          _webcontroller = WebViewController()
            ..setJavaScriptMode(JavaScriptMode.unrestricted)
            ..loadRequest(_paymentUrl!);
        }
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text("Payment"),
        backgroundColor: const Color(0xFF0055FF),
      ),
      body: _webcontroller != null
          ? WebViewWidget(controller: _webcontroller!)
          : Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: _error != null
                    ? Text(_error!, textAlign: TextAlign.center)
                    : _paymentUrl != null
                    // The built-in browser does not exist when running in Chrome
                    ? ElevatedButton(
                        onPressed: () => launchUrl(_paymentUrl!),
                        child: const Text('Open payment page'),
                      )
                    : const CircularProgressIndicator(),
              ),
            ),
    );
  }
}
