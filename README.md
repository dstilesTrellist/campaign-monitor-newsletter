# Campaign Monitor Newsletter

A WordPress plugin that adds a single-field email newsletter signup form via the Campaign Monitor API.

## Installation

1. Download this repo as a ZIP: **Code → Download ZIP**
2. In WordPress go to **Plugins → Add New → Upload Plugin**
3. Upload the ZIP and click **Activate**

## Configuration

Go to **Settings → CM Newsletter** and enter:

- **API Key** — Account Settings → API Keys in Campaign Monitor
- **Client ID** — Your Campaign Monitor Client ID
- **List API ID** — List Settings → API ID for your list

## Usage

```
[cm_newsletter_form]
```

Optional inline overrides:

```
[cm_newsletter_form placeholder="Your email…" button_text="Join Now" success_msg="You're in!"]
```
