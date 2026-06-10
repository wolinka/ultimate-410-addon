[🇹🇷 Türkçe (Turkish)](README-tr.md) | [🇬🇧 English](README.md)

# Ultimate 410 Addon

A WordPress plugin addon that extends Ultimate 410 functionality with a Post ID column and search capabilities.

## 🚀 Features

* **Post ID Column:** Displays the WordPress Post ID associated with each 410 URL
* **Clickable Post Links:** Click on a Post ID to directly edit the associated post
* **Post Type Display:** Shows the post type (post, page, custom post type) for each URL
* **Search Functionality:** Search through 410 URLs by URL slug
* **Seamless Integration:** Works alongside Ultimate 410 without modifying core plugin files

## ⚙️ Installation

1. Upload the `ultimate-410-addon` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. The addon will automatically integrate with Ultimate 410

## 🔧 How It Works

Once activated, the plugin adds a "Post ID" column to the Ultimate 410 URL table. For each URL, it attempts to find the matching WordPress post using multiple methods:

- WordPress `url_to_postid()` function
- Database query by post slug
- Path parsing for complex URLs

Use the search box at the top of the table to filter URLs by slug (e.g., `music/leona`).

Navigate to **Settings > Ultimate 410** to see the new column and features.

## 📁 File Structure

```
ultimate-410-addon/
├── ultimate-410-addon.php          # Main plugin file
├── includes/
│   └── class-url-table-addon.php   # Extended UrlTable class
└── README.md                       # Documentation
```

## 🛠️ Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Ultimate 410 plugin installed and activated

## 🤝 Contributing

Pull requests are welcome. For major changes, please open an issue first to discuss what you would like to change!

---
Built by [Özlem Çimen](https://www.linkedin.com/in/ozlemcimen/) — 
Enterprise WordPress consulting at [Wolinka](https://wolinka.com.tr)
