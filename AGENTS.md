# Contao AI Chatbot

## Project identity

- Composer package: `respinar/contao-ai-chatbot`
- PHP namespace: `Respinar\AiChatbotBundle`
- Bundle class: `RespinarAiChatbotBundle`
- Target: Contao 5.7+, PHP 8.3+

## Purpose

Build an AI chatbot for Contao that can answer questions using website knowledge and help convert visitors into qualified leads.

## Engineering rules

- Follow Contao 5.7 and Symfony conventions.
- Use PHP 8.3+, strict types and typed method signatures.
- Keep controllers thin; put business logic in services.
- Use dependency injection.
- Keep AI provider integrations behind `AiProviderInterface`.
- Never expose API credentials to the browser.
- Use native Contao backend, DCA and translation mechanisms.
- Prefer vanilla JavaScript and CSS for the frontend widget.
- Avoid unnecessary dependencies and premature abstractions.
- Do not implement roadmap features before the current phase requires them.
- Do not introduce deprecated APIs.
- Do not create Git commits unless explicitly requested.

## Initial development order

1. Verify bundle discovery and service registration.
2. Add configuration storage and backend settings.
3. Implement the AI provider abstraction and first provider.
4. Implement conversation persistence and processing.
5. Add the frontend chat widget.
6. Add website-content indexing and retrieval.
7. Add lead capture and lead management.
8. Add basic analytics.

## Definition of done

A change is complete when it is compatible with the target Contao version, validated, tested where practical, secure, and documented where necessary.
