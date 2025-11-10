# Crawl Service

This project is a web crawler designed to parse product information from multiple domains. Each domain has its own configuration and parser logic under the `domains` folder.

## Supported Domains
The crawler currently supports parsing for the following domains:
- amazon
- athome
- buycostumes
- ebay
- halloweencostumes
- halloweenexpress
- homedepot
- jcpenney
- lowes
- partycity
- spirithalloween
- target
- walmart
- wayfair

## How to Use
1. Go to `application_host/upload` web page in your browser.
2. Upload a text file containing a list of URLs to be crawled. An example file is provided as `example_urls_to_crawl.txt`.
3. Run the crawler according to your setup (see `index.php` for entry point).

## Folder Structure
- `configuration/` - General configuration files
- `domains/` - Domain-specific parsers and configs
- `general/` - General handler scripts
- `logs/` - Log files
- `upload/` - Uploads and current domain tracking

## Output
Parsed results are saved in the respective domain's `output` folder as CSV files.

## Requirements
- PHP (recommended to use with Laragon or similar local development environment)

## Example
To crawl URLs for a specific domain, add your URLs to a text file and follow the instructions above. The results will be available in the corresponding output folder.
