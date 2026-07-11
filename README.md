# yourls-prune-inactive-links-plugin

A maintenance plugin for YOURLS that automatically deletes old links that have not received any recent clicks to keep your database clean and performant.

## Features

- **Automated Background Pruning**: Runs periodically to clean up redirects based on your chosen interval.
- **Customizable Thresholds**:
  - **Link Age**: Only inspect links older than X days.
  - **Click Inspection Window**: Examine click logs within a specific window of Y days.
  - **Max Clicks**: Define a click threshold (e.g. delete links that got $\le$ $N$ clicks in that period).
- **Dry Run Mode**: Test your parameters and view the counts of matched links without actually deleting them from the database.
- **Manual Trigger**: Run the pruning routine instantly from the settings panel.
- **Prune ALL Links**: A button to permanently delete all links in your database (comes with a double-confirmation safety popup).

## Installation

1. Copy or move the `prune-inactive-links` directory into your YOURLS `user/plugins/` directory.
2. Go to your YOURLS Administration Panel and navigate to **Plugins**.
3. Locate **Prune Inactive Links** and click **Activate**.

## Usage

After activation, navigate to **Prune Inactive Links Settings** in the admin sidebar navigation menu to configure your thresholds, toggle Dry Run mode, or trigger manual prunes.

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
