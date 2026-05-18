# GTranslate URL Manager Pro

WordPress plugin for multi-language URL management with custom translation override. Works with **ANY language** from GTranslate widget automatically.

## 🎯 Features

✅ **Admin Settings Page** - Configure plugin behavior from the WordPress dashboard  
✅ **Dynamic Language Sync** - Sync active languages directly from the main GTranslate plugin with one click  
✅ **Smart Custom Translation Override** - Control specific text elements manually, or let GTranslate handle them automatically  
✅ **Snippet Generator** - Quickly copy-paste the correct HTML attributes for your site  
✅ **Clean URLs** - Format: `/en/page/`, `/zh-CN/contact/`, `/id/products/`  
✅ **Precision Routing** - Fixed bug where character-matching logic could strip path characters (e.g., `/academics/`)  
✅ **No Page Reload** - URL updates instantly when switching languages  

---

## 📦 Installation

1. Upload the `gtranslate-url-manager-pro` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Settings → GTranslate URL Manager**.
4. Click **"Sync from GTranslate Plugin"** to automatically configure your site's languages.

---

## ⚙️ Settings

Navigate to **Settings → GTranslate URL Manager** to access:

- **Sync from GTranslate Plugin:** Automatically imports your active languages and default language.
- **Enable URL Management:** Toggle the `/lang/` prefixing in the browser.
- **Enable Custom Translations:** Toggle the manual override system.
- **GTranslate Detection Delay:** Adjust timing for slow-loading widgets.
- **Default Language:** Set your site's primary language code (e.g., `en`).
- **Your Site Languages:** Manual list of language codes used for the **Snippet Generator**.

---

## 🚀 Usage

### Snippet Generator
Use the generator in the settings page to get a copyable HTML block. 

### Smart Partial Overrides
The plugin is "smart." If you provide a custom translation for some languages but not others, GTranslate will automatically handle the missing ones.

**Example:**
```html
<span class="custom-translate" 
      data-en="Manual English" 
      data-zh-CN="中文手册">
  Original Text
</span>
```
- **In English:** Shows "Manual English" (Override)
- **In Chinese:** Shows "中文手册" (Override)
- **In Indonesian:** GTranslate **automatically** translates "Original Text" into Indonesian! ✅

---

## 🔧 How It Works

1. **Caching:** On page load, the plugin caches the original text of all `.custom-translate` elements.
2. **Override Logic:** 
   - If `data-{lang}` exists: Apply custom text and block GTranslate (`notranslate`).
   - If `data-{lang}` is missing: Restore original text and allow GTranslate to translate it.
3. **URL Sync:** The browser URL updates to match the language prefix without a page refresh. Logic ensures that characters from valid paths (like `/academics/`) are never stripped.

---

## 📋 Requirements

- WordPress 5.0+
- GTranslate plugin installed and active
- Writable `.htaccess` file

---

## 📝 Changelog

### Version 2.3.0
- ✅ **New Feature:** Enhanced Snippet Generator with Live Preview.
- ✅ Added multi-language input fields in the generator for easier custom translation management.
- ✅ Improved clipboard copy logic with fallback for older browsers.
- ✅ Bumped version to 2.3.0.

### Version 2.2.1
- ✅ **Fixed Critical Bug:** Prevented character stripping on paths starting with 2-letter patterns (e.g., `/academics/`).
- ✅ Refined .htaccess and JS Regex logic.

### Version 2.2.0
- ✅ Added **Dynamic Language Sync** from GTranslate database.
- ✅ Added support for `fincl_langs` and `incl_langs` detection.

### Version 2.1.0
- ✅ Added Admin Settings Page & Snippet Generator.
- ✅ Added "Smart Partial Overrides" (Automatic fallback to GTranslate).

### Version 2.0.0
- Initial multi-language support (all languages).

---

## 📄 License

GPL v2 or later
