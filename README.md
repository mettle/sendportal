<p align="center"><img src="https://sendportal.io/img/sendportal.png" width="250"></p>


Modern open-source self-hosted email marketing.

- [Website](https://sendportal.io)
- [Documentation](https://sendportal.io/docs)

## Introduction

The core functionality of SendPortal is contained within the [SendPortal Core](https://github.com/mettle/sendportal-core) package. If you would like to add SendPortal to an existing application that already handles user authentication, you only require [SendPortal Core](https://github.com/mettle/sendportal-core).

## Features
SendPortal includes subscriber and list management, email campaigns, message tracking, reports and multiple workspaces/domains in a modern, flexible and scalable application.

SendPortal integrates with [Amazon SES](https://aws.amazon.com/ses), [Postmark](https://postmarkapp.com), [Sendgrid](https://sendgrid.com), [Mailgun](https://www.mailgun.com/) and [Mailjet](https://www.mailjet.com).

The [SendPortal](https://github.com/mettle/sendportal) application acts as a wrapper around SendPortal Core. This will allow you to run your own copy of SendPortal as a stand-alone application, including user authentication and multiple workspaces.

## Installation

If you would like to install SendPortal as a stand-alone application, please follow the [installation guide](https://sendportal.io/docs/v4/getting-started/installation).

If you would like to add SendPortal to an existing application, please follow the [package installation guide](https://sendportal.io/docs/v4/getting-started/package-installation).

If you are upgrading from SendPortal V3, please follow the [upgrade guide](https://sendportal.io/docs/v4/getting-started/upgrade-guide).

## Unlayer email builder

This fork embeds the [Unlayer](https://unlayer.com) drag-and-drop email builder on **Templates** and **Campaigns** content screens via app-layer view overrides in `resources/views/sendportal` (no vendor hacks).

1. Set `UNLAYER_PROJECT_ID` in `.env` (public project id from the Unlayer console).
2. Run migrations (`php artisan migrate`) so `unlayer_design` columns exist on templates and campaigns.
3. Open **Templates → Create/Edit** or **Campaigns → Create/Edit** — use the **Unlayer | HTML** toggle.
4. **Unlayer** mode: on save, exported HTML goes to `content` and design JSON to `unlayer_design` (for re-edit).
5. **HTML** mode: paste/edit raw HTML in a textarea (classic SendPortal). On save, only `content` is updated; existing `unlayer_design` is left unchanged so you can switch back. Pasted HTML does **not** rebuild Unlayer JSON.
6. Last mode is remembered per form in `localStorage`. If design JSON already exists, the form defaults to Unlayer.

Optional env keys: `UNLAYER_DISPLAY_MODE` (default `email`), `UNLAYER_EDITOR_HEIGHT` (default `700px`).

In the Unlayer project settings, add your app domain (e.g. `sendportal.test`) under Allowed Domains for production embeds.

## Requirements
SendPortal V4 requires:

- PHP 8.3+
- Laravel 13
- MySQL (≥ 5.7) or PostgreSQL (≥ 10)

If you are on PHP 8.2 or Laravel 10/11, please use [SendPortal V3](https://github.com/mettle/sendportal/releases/tag/v3.0.0)

If you are on an earlier version of PHP (7.3+) or Laravel (8+), please use [SendPortal V2](https://github.com/mettle/sendportal/releases/tag/v2.0.4)
