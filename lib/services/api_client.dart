import 'dart:convert';

import 'package:http/http.dart' as http;

class ApiClient {
  ApiClient({required this.baseUrl, http.Client? httpClient})
    : _httpClient = httpClient ?? http.Client();

  final String baseUrl;
  final http.Client _httpClient;

  String? _cookie;

  Map<String, String> _headers([Map<String, String>? extraHeaders]) {
    return {if (_cookie != null) 'Cookie': _cookie!, ...?extraHeaders};
  }

  Map<String, String> _authorizedHeaders(
    String? bearerToken, [
    Map<String, String>? extraHeaders,
  ]) {
    return _headers({
      if (bearerToken != null && bearerToken.isNotEmpty)
        'Authorization': 'Bearer $bearerToken',
      ...?extraHeaders,
    });
  }

  Uri _uri(String path) {
    final cleanBaseUrl = baseUrl.endsWith('/')
        ? baseUrl.substring(0, baseUrl.length - 1)
        : baseUrl;
    final cleanPath = path.startsWith('/') ? path : '/$path';

    return Uri.parse('$cleanBaseUrl$cleanPath');
  }

  void _saveCookie(http.Response response) {
    final setCookie = response.headers['set-cookie'];
    if (setCookie == null || setCookie.isEmpty) return;

    final phpSessionCookie = setCookie
        .split(',')
        .map((item) => item.trim())
        .firstWhere(
          (item) => item.startsWith('PHPSESSID='),
          orElse: () => setCookie.split(';').first,
        );

    _cookie = phpSessionCookie.split(';').first;
  }

  dynamic _decodeBody(http.Response response) {
    if (response.body.isEmpty) return null;

    try {
      return jsonDecode(response.body);
    } on FormatException {
      return null;
    }
  }

  ApiResponse _toApiResponse(http.Response response) {
    return ApiResponse(
      statusCode: response.statusCode,
      headers: response.headers,
      data: _decodeBody(response),
      rawBody: response.body,
    );
  }

  Future<ApiResponse> get(
    String path, {
    String? bearerToken,
    Map<String, String>? headers,
  }) async {
    final response = await _httpClient.get(
      _uri(path),
      headers: _authorizedHeaders(bearerToken, headers),
    );

    _saveCookie(response);
    return _toApiResponse(response);
  }

  Future<ApiResponse> postForm(
    String path,
    Map<String, String> body, {
    Map<String, String>? headers,
  }) async {
    final response = await _httpClient.post(
      _uri(path),
      headers: _headers(headers),
      body: body,
    );

    _saveCookie(response);
    return _toApiResponse(response);
  }

  Future<ApiResponse> postJson(
    String path,
    Map<String, dynamic> body, {
    String? bearerToken,
    Map<String, String>? headers,
  }) async {
    final response = await _httpClient.post(
      _uri(path),
      headers: _authorizedHeaders(bearerToken, {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        ...?headers,
      }),
      body: jsonEncode(body),
    );

    _saveCookie(response);
    return _toApiResponse(response);
  }

  void clearSession() {
    _cookie = null;
  }

  void close() {
    _httpClient.close();
  }
}

class ApiResponse {
  const ApiResponse({
    required this.statusCode,
    required this.headers,
    required this.data,
    required this.rawBody,
  });

  final int statusCode;
  final Map<String, String> headers;
  final dynamic data;
  final String rawBody;

  Map<String, dynamic> get jsonMap {
    final value = data;

    if (value is Map<String, dynamic>) {
      return value;
    }

    if (value is Map) {
      return Map<String, dynamic>.from(value);
    }

    throw const FormatException('API 回應不是有效的 JSON 物件');
  }

  bool get isHttpOk {
    return statusCode >= 200 && statusCode < 300;
  }
}
