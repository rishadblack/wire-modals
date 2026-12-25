# Contributing

Contributions are welcome and will be fully credited.

Contributions are accepted via Pull Requests on [Github](https://github.com/rishadblack/wire-modals).

## Setup

PHP 8.4 and Node 24 are enough; no application is needed.

```bash
composer install
npm install
npx playwright install chromium
```

```bash
composer check          # code style, static analysis and feature tests
composer test:browser   # builds tests/Browser/app.js, then runs the browser tests
```

Rebuild with `npm run build:test` after changing anything in `resources/js`. Playwright is pinned to 1.65 because the
server of 1.66.1 stops when its input closes, which is how Pest starts it.

## Pull Requests

- **Add tests!** - Your patch won't be accepted if it doesn't have tests.

- **Document any change in behaviour** - Make sure the `readme.md` and any other relevant documentation are kept up-to-date.

- **Consider our release cycle** - We try to follow [SemVer v2.0.0](http://semver.org/). Randomly breaking public APIs is not an option.

- **One pull request per feature** - If you want to do more than one thing, send multiple pull requests.

- **Send coherent history** - Make sure each individual commit in your pull request is meaningful. If you had to make multiple intermediate commits while developing, please [squash them](http://www.git-scm.com/book/en/v2/Git-Tools-Rewriting-History#Changing-Multiple-Commit-Messages) before submitting.


**Happy coding**!
