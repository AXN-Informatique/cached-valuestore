# Cached Valuestore

This is an extension of [`spatie/valuestore`](https://github.com/spatie/valuestore) that introduces a local cache in the class. Thanks to Spatie for providing such a great package ecosystem. This is an under appreciated awesome package IMO.

---

*This is a fork of [Cached Valuestore](https://github.com/timacdonald/cached-valuestore) by [Tim MacDonald](https://github.com/timacdonald) until he finds time to update his. If he can find it between two awesomes features/improvement he brings to [Laravel](https://laravel.com/).*

**A very big thank you to him for all the work he does!**

In order to facilitate the use of this fork we allowed ourselves to put our own vendor rather than having to indicate the location of the repository in the compser.json file. But we left the original namespace.

---

## Installation

You can install using [composer](https://getcomposer.org/) from [Packagist](https://packagist.org/packages/axn/cached-valuestore)

```
$ composer require axn/cached-valuestore
```

## Usage

Please refer to the [original package docs](https://github.com/spatie/valuestore) for general usage. The only new method is the ability to clear the cache - however this is done when persisting so you probably won't ever need it.

```php
$valuestore->clearCache();
```

### Atomic writes

The file is replaced atomically: the values are written to a temporary file in the same directory, which is then renamed over the target. A concurrent reader (another request, another process of a parallel test suite) sees the previous contents or the new ones, never an empty or partial file.

- The permissions, owner and group of the existing file are kept; a new file gets the permissions of a plain write.
- A symbolic link is written through, not replaced.
- When no temporary file can be created in the directory (not writable), or when the process may not give it the owner and group of the existing file (a deployment user rewriting a file of the web server, for instance), the file is written in place, as `spatie/valuestore` does.

## Thanksware

You are free to use this package, but I ask that you reach out to someone (not me) who has previously, or is currently, maintaining or contributing to an open source library you are using in your project and thank them for their work. Consider your entire tech stack: packages, frameworks, languages, databases, operating systems, frontend, backend, etc.

## Upgrade v1 > v2

- The cache is now an instance variable rather than a static variable.
- Any calls to `Valuestore::clearCache();` need to be replaced with `$valuestore->clearCache();`.