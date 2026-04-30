/**
 * GTranslate URL Manager Pro
 * Handles multi-language URL management + Custom translation override
 * Works with ANY language detected from GTranslate widget
 */

(function() {
    'use strict';

    // Settings (passed from PHP via wp_localize_script)
    const settings = window.gt_settings || {
        enable_url: true,
        enable_custom: true,
        delay: 500,
        default_lang: 'en'
    };

    let currentLanguage = null;

    /**
     * Get the current active language from gt-current-lang class
     */
    function getActiveLanguage() {
        const activeLink = document.querySelector('.gt-current-lang');
        if (activeLink) {
            const langCode = activeLink.getAttribute('data-gt-lang');
            return langCode || settings.default_lang;
        }
        return settings.default_lang;
    }

    /**
     * Get language from HTML lang attribute (alternative method)
     */
    function getLanguageFromHTML() {
        const htmlLang = document.documentElement.getAttribute('lang');
        
        if (!htmlLang || htmlLang === 'auto') {
            return settings.default_lang;
        }
        
        // Extract language code (handles both "en" and "en-US" formats)
        return htmlLang.split('-')[0].toLowerCase();
    }

    /**
     * Update the URL with the language prefix without reloading
     */
    function updateURL(lang) {
        if (!settings.enable_url) return;

        const currentPath = window.location.pathname;
        const currentSearch = window.location.search;
        const currentHash = window.location.hash;
        
        // Remove existing language prefix ONLY if it's a valid code followed by / or end of string
        // This regex ensures we don't strip characters from words like /academics/
        let cleanPath = currentPath.replace(/^\/([a-z]{2}(-[A-Z]{2})?)(\/|$)/, '/');
        
        // Ensure path starts with /
        if (!cleanPath.startsWith('/')) {
            cleanPath = '/' + cleanPath;
        }
        
        // Handle homepage
        if (cleanPath === '/' || cleanPath === '') {
            cleanPath = '/';
        }
        
        // Build new URL with language prefix
        const newPath = `/${lang}${cleanPath}`;
        const newURL = newPath + currentSearch + currentHash;
        
        // Only update if URL is different
        if (window.location.pathname !== newPath) {
            window.history.pushState({}, '', newURL);
            console.log(`GTranslate Pro: URL updated to ${newURL}`);
        }
    }

    /**
     * Store original content of custom-translate elements
     */
    function storeOriginalContent() {
        if (!settings.enable_custom) return;

        const elements = document.querySelectorAll('.custom-translate');
        elements.forEach(element => {
            if (!element.hasAttribute('data-gt-orig')) {
                // Store the original HTML/Text
                element.setAttribute('data-gt-orig', element.innerHTML);
            }
        });
        console.log(`GTranslate Pro: Cached original content for ${elements.length} elements`);
    }

    /**
     * Update all custom-translate elements based on current language
     */
    function updateCustomTranslations(language) {
        if (!settings.enable_custom) return;

        console.log('GTranslate Pro: Updating custom translations to:', language);
        
        const elements = document.querySelectorAll('.custom-translate');
        
        elements.forEach((element) => {
            // Get the translation for this language from data attribute
            const translation = element.getAttribute('data-' + language);
            const originalContent = element.getAttribute('data-gt-orig');
            
            if (translation) {
                // APPLY CUSTOM TRANSLATION
                // Remove all child nodes
                while (element.firstChild) {
                    element.removeChild(element.firstChild);
                }
                
                // Set custom text
                element.textContent = translation;
                
                // Prevent GTranslate from translating this element
                element.setAttribute('translate', 'no');
                element.classList.add('notranslate');
                
                console.log(`GTranslate Pro: Applied custom override for ${language}`);
            } else if (originalContent !== null) {
                // RESTORE ORIGINAL (Allow GTranslate to translate automatically)
                element.innerHTML = originalContent;
                
                // Allow GTranslate to translate
                element.removeAttribute('translate');
                element.classList.remove('notranslate');
                
                console.log(`GTranslate Pro: No override for ${language}, restoring original for GTranslate to handle`);
            }
        });
    }

    /**
     * Handle language change (URL + Custom translations)
     */
    function handleLanguageChange(newLang) {
        if (newLang === currentLanguage) {
            return; // No change
        }
        
        console.log('GTranslate Pro: Language changed to', newLang);
        currentLanguage = newLang;
        
        // Update URL
        updateURL(newLang);
        
        // Update custom translations after small delay
        setTimeout(() => {
            updateCustomTranslations(newLang);
        }, 100);
    }

    /**
     * Check if URL has language prefix and redirect if needed
     */
    function handleLanguagePrefix() {
        if (!settings.enable_url) return false;

        const currentPath = window.location.pathname;
        // Updated regex to ensure we only match language codes followed by / or end of string
        const langMatch = currentPath.match(/^\/([a-z]{2}(-[A-Z]{2})?)(\/.*|$)/);
        
        if (langMatch) {
            const lang = langMatch[1];
            let cleanPath = langMatch[3] || '/';
            
            // Ensure cleanPath starts with /
            if (!cleanPath.startsWith('/')) {
                cleanPath = '/' + cleanPath;
            }
            
            sessionStorage.setItem('gtranslate_target_lang', lang);
            window.location.replace(cleanPath + window.location.search + window.location.hash);
            return true;
        }
        return false;
    }

    /**
     * Initialize URL and translations on page load
     */
    function initializeOnLoad() {
        // First, cache all original content
        storeOriginalContent();

        setTimeout(() => {
            const targetLang = sessionStorage.getItem('gtranslate_target_lang');
            
            if (targetLang) {
                sessionStorage.removeItem('gtranslate_target_lang');
                
                const activeLink = document.querySelector('.gt-current-lang');
                const currentLang = activeLink ? activeLink.getAttribute('data-gt-lang') : settings.default_lang;
                
                if (currentLang !== targetLang) {
                    const targetLink = document.querySelector(`[data-gt-lang="${targetLang}"]`);
                    if (targetLink) {
                        targetLink.click();
                    }
                }
                
                currentLanguage = targetLang;
                updateURL(targetLang);
                
                setTimeout(() => {
                    updateCustomTranslations(targetLang);
                }, 300);
            } else {
                const activeLang = getActiveLanguage();
                currentLanguage = activeLang;
                updateURL(activeLang);
                updateCustomTranslations(activeLang);
            }
        }, settings.delay);
    }

    /**
     * Watch for language changes via gt-current-lang class
     */
    function setupLanguageObserver() {
        const wrapper = document.querySelector('[id^="gt-wrapper-"]');
        if (!wrapper) return;

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    const target = mutation.target;
                    if (target.classList.contains('gt-current-lang')) {
                        const newLang = target.getAttribute('data-gt-lang') || settings.default_lang;
                        handleLanguageChange(newLang);
                    }
                }
            });
        });

        const languageLinks = wrapper.querySelectorAll('.glink');
        languageLinks.forEach((link) => {
            observer.observe(link, {
                attributes: true,
                attributeFilter: ['class']
            });
        });
    }

    /**
     * Watch for HTML lang attribute changes
     */
    function setupHTMLLangObserver() {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'lang') {
                    const newLang = getLanguageFromHTML();
                    if (newLang && newLang !== currentLanguage) {
                        handleLanguageChange(newLang);
                    }
                }
            });
        });

        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['lang']
        });
    }

    /**
     * Initialize everything
     */
    function init() {
        const redirected = handleLanguagePrefix();
        if (redirected) return;
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                initializeOnLoad();
                setupLanguageObserver();
                setupHTMLLangObserver();
            });
        } else {
            initializeOnLoad();
            setupLanguageObserver();
            setupHTMLLangObserver();
        }
    }

    init();

})();