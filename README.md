# yourls-prune-inactive-links-plugin

A maintenance plugin for YOURLS that automatically deletes old links that have not received any recent clicks to keep your database clean and performant.

## Features

- **Automated Pruning**: Automatically identifies and deletes links created more than 7 days ago that have not received any clicks in the last 7 days.
- **Database Optimization**: Keeps the links table lightweight by purging inactive redirects.
- **Set-and-Forget**: Runs silently in the background of your YOURLS instance.

## Installation

1. Copy or move the `prune-inactive-links` directory into your YOURLS `user/plugins/` directory.
2. Go to your YOURLS Administration Panel and navigate to **Plugins**.
3. Locate **Prune Inactive Links** and click **Activate**.

## Usage

Once activated, the plugin hooks into YOURLS page loads to periodically run pruning routines on your database. No manual configuration is required.

## Authors

- **Bluscream**
- **Antigravity.AI**

## Other Plugins

Check out our other YOURLS plugins:
- [Manage Protocols](../manage-protocols): Add, view, toggle, and delete allowed URL protocols.
- [Public Shortener Front Page](../public-shortener): A premium, Turnstile-secured public URL shortener.
- [Modern Clicks Log Viewer](../modern-log-viewer): Responsive table of click logs with GeoLite2 geolocation.

## AI Disclaimer

This plugin was created and is maintained with the assistance of Antigravity, an agentic AI coding assistant by Google DeepMind.
