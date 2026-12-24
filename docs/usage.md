## Prepare your contexts

After (or before) the installation of LangRouter you have to prepare your
contexts.

1. Create one context for each language and name it with the language name.
   Normally the context key would be equal with the cultureKey context setting
   of that language, i.e. `en` as **context key** and `English` as **context
   name** when the cultureKey is `en`.
2. Create the context setting **base_url** in each context and set it to `/`.
   If MODX is installed in a subfolder, set it to that folder, i.e.
   `/subfolder/`.
3. Create the context setting **cultureKey** in each context and set it to the
   according cultureKey, i.e. `en`.
4. Optionally create the context setting **cultureKeyAliases** in each context
   and set it to a comma-separated list of other culture keys to which this
   context should respond, i.e. `de,nl`.
5. For each context create a **site_url** context setting and fill it with the
   following value: `{url_scheme}{http_host}{base_url}{cultureKey}/`. MODX
   handles the placeholder replacements in that setting on its own.
6. Fill the MODX system setting **babel.contextDefault** with the context key of
   the default language, if you did not fill this during the installation of
   LangRouter.
7. In head section of the template insert the following line `<base
   href="[[!++site_url]]">`.
8. Include the static files from the assets folder in your installation with
   `[[++assets_url]]path/to/static_file`, i.e. `<link
   href="[[++assets_url]]css/site.css" rel="stylesheet">` or `<img
   src="[[++assets_url]]images/whatever.jpg" … >`. You can use
   `[[++base_url]]path/to/static_file`, if your assets are not located inside the
   assets folder.
9. Set the MODX system setting **link_tag_scheme** to `-1` (URL is relative to
   site_url)

To create these settings easily, you can use the [Cross Contexts
Settings](https://modx.com/extras/package/crosscontextssettings) extra available
on MODX Extras.

### Example

Example settings for an `en` context

| Context setting   | Value                                            |
|-------------------|--------------------------------------------------|
| base_url          | `/`                                              |
| cultureKey        | `en`                                             |
| cultureKeyAliases | `de,nl`                                          |
| site_url          | `{url_scheme}{http_host}{base_url}{cultureKey}/` |

## How the language is chosen

1. If the URL starts with a culture key or a culture key alias, i.e.
   `/de/page`, the according context is used. The case doesn't matter.
2. Otherwise the languages of the browser (`Accept-Language` header) are checked
   in the order of their preference. An exact match wins, then a shorter tag
   (`de-AT` matches `de`), then another region of the same language (`de`
   matches `de-CH`).
3. If no browser language matches, the default context is used.

Set `langrouter.detectBrowserLanguage` to No to skip the second step. A URL
without a culture key then always uses the default context. So the default
language can stay at `/`, if the **site_url** of its context contains no culture
key.

In the second and third case the visitor is redirected to the URL of that
context, using the response code of `langrouter.response_code`. Requests other
than `GET` and `HEAD`, i.e. `POST`, are redirected with a `307`, which keeps
the submitted data.

A `GET` or `HEAD` request of a culture key without a trailing slash, i.e. `/de`,
is always redirected to `/de/` with a `301`. So a resource in the site root with
the same alias as a culture key can't be reached without a URL suffix.

!!! note

    Browsers cache a `301` redirect. The default is `HTTP/1.1 302 Found` since
    LangRouter 1.5.0, but an upgrade keeps the existing value of
    `langrouter.response_code`.
    Clear the site cache after changing the culture keys or aliases of a context.

!!! warning "The context web as a language context"

    Since LangRouter 1.5.0 visitors are also redirected if the detected context
    is `web` and the requested URL differs from its **site_url**, i.e. if the
    **site_url** contains the culture key. Without the culture key nothing
    changes for that context.

## Disable LangRouter on certain contexts

List the context keys in the system setting `langrouter.excludedContexts`, i.e.
for a context with its own domain or for an API. LangRouter does nothing for
requests of these contexts, and it doesn't redirect visitors to them, even if
they are listed in `langrouter.contextKeys` or `babel.contextKeys`. Their
culture key URLs, i.e. `/fr/`, aren't routed anymore either.

Don't exclude the default context. Don't exclude the context that MODX loads in
`index.php` (normally `web`) if it serves the other languages too, as this
disables LangRouter for all of them.

If another plugin switches to such a context on the `OnHandleRequest` event, it
has to run before LangRouter. Clear the site cache after changing the setting.

## System settings

LangRouter uses the following system settings in the namespace `langrouter`:

| Key                              | Name                    | Description                                                                         | Default                          |
|----------------------------------|-------------------------|-------------------------------------------------------------------------------------|----------------------------------|
| langrouter.contextDefault        | Default Context         | Default Context for LangRouter (supersedes babel.contextDefault system setting).    | babel.contextDefault, then `web` |
| langrouter.contextKeys           | Context Keys            | Comma-separated list of context keys LangRouter should route to.                    | babel.contextKeys                |
| langrouter.debug                 | Debug                   | Log debug information in MODX error log.                                            | No                               |
| langrouter.detectBrowserLanguage | Detect Browser Language | Redirect by the browser language, if the culture key is not set.                    | Yes                              |
| langrouter.excludedContexts      | Excluded Contexts       | Comma-separated list of context keys on which LangRouter is disabled.               | -                                |
| langrouter.response_code         | Response Code           | Response code for the redirect to the right context, if the culture key is not set. | HTTP/1.1 302 Found               |

!!! danger "Redirect loops possible"

    Please don't activate the **friendly_urls_strict** MODX system setting, if
    you use LangRouter. That can cause nasty redirect loops.

## Usage with other extras

!!! warning "Other routing plugins"

    Other plugins that route requests or switch contexts on the
    `OnHandleRequest` event, i.e. SmartRouting, can conflict with LangRouter.
    A typical symptom is that a URL with a culture key, i.e. `/de/`, shows the
    pages of another context. Use only one of these plugins, or make sure that
    they don't handle the same requests.

Some extras settings have to be changed to work well with LangRouter (and other
routing plugins):

### pThumb

Please set the system setting `phpthumbof.cache_url` to `/`. Otherwise, the
generated thumbnail path of the snippet/output filter will contain the
`{base_url}{cultureKey}` prefix.

On the other hand, you can add an additional .htaccess rule that removes this
prefix. In the following example, you need to change the list of culture keys.
It must be inserted before the friendly URLs part:

```
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^(en|de|fr|nl)/assets(.*)$ assets$2 [L,QSA]
```
