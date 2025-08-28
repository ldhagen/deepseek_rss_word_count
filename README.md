# RSS Word Counter

A PHP-based web application that analyzes RSS feeds, performs word frequency analysis, and allows you to explore articles containing specific words.

## Features

- 📰 **RSS Feed Management**: Add, remove, and manage multiple RSS feeds
- 🔍 **Word Frequency Analysis**: Count words across selected RSS feeds
- 🚫 **Stopword Filtering**: Customizable list of words to exclude from counts
- 📊 **Feed-specific Analysis**: View word counts per feed or combined
- 🔗 **Article Exploration**: Click on words to see source articles
- 📱 **Responsive Design**: Works on desktop and mobile devices
- 💾 **Persistent Storage**: Settings saved in JSON files
- 🎯 **Session Management**: Results persist across page loads

## Requirements

- PHP 7.0 or higher
- Web server with URL access enabled (`allow_url_fopen`)
- JSON extension (usually enabled by default)

## Installation

1. **Clone or download** the project files to your web server
2. **Set file permissions**:
   ```bash
   chmod 644 *.json
   chmod 644 *.php
