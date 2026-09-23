# Contao AI Chatbot

A Contao extension in development for answering visitor questions and qualifying leads.

## Local installation

The package requires PHP 8.3+ with Sodium, Contao 5.7 and Composer. It is not published yet.
Run these commands in a Contao project, using the absolute path to this checkout.

```bash
composer config repositories.ai-chatbot path /absolute/path/to/contao-ai-chatbot
composer require respinar/contao-ai-chatbot:dev-main
vendor/bin/contao-console assets:install public
vendor/bin/contao-console cache:clear
vendor/bin/contao-console debug:router respinar_ai_chatbot_message
```

Contao Manager registers the bundle automatically. No database migration is needed
for the settings.

## Chatbot configuration

Open **System → AI chatbot** in the Contao backend over HTTPS. This standalone
module applies to all sites in the installation. Grant the **AI chatbot**
backend module permission only to users who should manage the OpenAI key and
enable paid requests. Existing settings and the encrypted key carry over from
the previous Settings screen.

Enter a **Chatbot title** for the chat window. A frontend module’s **Headline**
overrides this shared title, so you can set different names for each language.
With both fields blank, the widget uses the translated default, such as
“AI assistant” in English.

### OpenAI

1. Create a dedicated [OpenAI project key](https://platform.openai.com/api-keys)
   with access to the Responses API and enter it in **OpenAI API key**.
2. Enter an **OpenAI model ID** for a text model your project can access that
   supports the [Responses API](https://developers.openai.com/api/docs/guides/text).
   The bundle has no default model.
3. Optionally add **Chatbot instructions**. Contao logs changes to ordinary
   settings and normalizes whitespace. Keep secrets out of the model and instructions.
4. Save, then reopen **AI chatbot**. **Key saved** confirms local storage only.
   Enable the chatbot when ready to accept billable requests on the public endpoint.

The backend always renders an empty password field. Leave it blank to keep the
key, paste a replacement to rotate it, or check **Remove the saved key** and
leave the field blank to delete it locally. Revoke old keys in OpenAI separately.

The key is encrypted in Contao’s local configuration using Sodium and a key
derived from Symfony’s application secret. Keep this secret private and stable
across deployments. Re-enter the key if the application secret changes. Use
production mode with debugging and request-body logging disabled for real keys.

## Frontend widget

1. Enable the widget in **System → AI chatbot**.
2. In **Themes → Frontend modules**, create an **AI chatbot** module under
   **Miscellaneous**. Leave the headline blank to use the shared title.
3. Add the module once to a page layout for site-wide use or insert it in an
   article for a single page. Saving the backend form invalidates tagged
   Contao pages that use the widget.

When the widget is enabled but the API key is missing or unreadable, or the
model ID is blank, opening the chat shows a translated service-unavailable
message and no input form. This check makes no OpenAI request. If the service
fails during a conversation, the widget shows the message and restores the draft.

The launcher appears at the bottom right, or bottom left on right-to-left pages.
English and Persian labels are included. Press Enter to send, Shift+Enter for a
new line and Escape to close. Closing the panel keeps the transcript and draft
until the page reloads. Failed requests restore the draft for editing or retry.

The module loads its CSS and JavaScript through Contao only when rendered.
If the public web directory differs from `public`, adjust the installation command.
To change the accent color, override `.rai-chat { --rai-accent: #10584e; }` in
your theme. The template is `@Contao/frontend_module/ai_chatbot.html.twig`.

## Message endpoint

The widget posts JSON such as `{"message":"Hello"}` to `/_ai-chatbot/message`.
The server sends only the current message and configured instructions to OpenAI
with `store: false`, a 25-second timeout and a maximum of 1,024 output tokens.
The widget renders `{"reply":"How can I help?"}` as plain text. Each turn is
independent. The bundle does not persist conversation history or index site content.

The endpoint is public when enabled, even on sites without a widget. Limit access
at the server if needed and monitor OpenAI usage. The default Symfony rate limiter
allows 10 messages per minute per client IP. Configure trusted proxies correctly
when running behind a proxy. Rate limiting does not impose a total spending cap.

The endpoint accepts up to 2,000 characters in a JSON body up to 16 KiB. It returns
HTTP 404 when disabled, 400/413/415 for invalid requests, 429 with `Retry-After`
when rate limited and 503 for missing settings or provider failures. Visitors do
not receive OpenAI error details.

## Development

Run these commands in the bundle checkout.

```bash
composer install
composer validate --strict
composer test
```

The tests cover Manager registration, backend settings, module visibility,
template discovery and translations. Route tests use a Symfony test kernel
with Contao framework initialization mocked. The OpenAI tests use temporary
Contao configuration files and a mock HTTP client. They require no API key.

## License

MIT
