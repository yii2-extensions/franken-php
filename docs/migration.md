# Migrate an existing worker

Use the [upgrade guide](../UPGRADE.md) for dependency and API changes. Verify the application's behavior after updating.

## Request isolation

Run successive requests in one worker. Keep request, response, error handler, session, and user out of
`persistentComponents`. The bridge retains `db` and `cache` by default.

## Cookies and sessions

Keep native PHP session cookies disabled before opening sessions. Configure the request cookie validation secret. The
response uses that secret to sign cookies.

Test two visitors, a missing cookie, and tampered or malformed cookies. The bridge opens no session by itself and
synchronizes session IDs on every request. Preserve that synchronization in any overridden bridge hooks.

## Response lifecycle

Confirm `EVENT_AFTER_SEND` runs once after successful emission and does not run if emission fails. The runner owns
`finalize()`. Remove application hooks that call it again or invoke Yii `Response::send()`.

Confirm an after-send exception propagates without a second finalization. Keep download streams open until emission
completes. Check HEAD status and headers with an empty body, GET response bytes, partial downloads, and an upload
followed by a request with no files. Use the bridge's `http\UploadedFile` when retrieving model uploads.

## JSON bodies

Send an `application/json` request with the Yii JSON parser configured. `ServerRequest::fromGlobals()` leaves an
unparsed JSON body as `null` so the parser can read it. It preserves nonempty `$_POST` and native POST form bodies. An
existing parsed body, even `[]`, skips the parser. Check a valid payload and a malformed one against the bridge's
[JSON example](https://github.com/yii2-extensions/psr-bridge/blob/main/docs/examples.md#json-from-sapi).

Run the application through FrankenPHP as well as the package's mocked unit suite. A passing unit suite does not verify
the native request reset, streaming, TLS, or worker restart behavior.

[Back to documentation](../README.md#documentation)
