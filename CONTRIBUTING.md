# Contributing

Fusion follows a trunk-based approach with `main` as the development branch and separate release branches for each minor version, such as:

- `2.2`: Release branch
  - `2.2.0`: Initial release
  - `2.2.1`: Patch release
- `2.3`: Release branch
  - `2.3.0`: Initial release

> [!NOTE]
> New features must be discussed and agreed upon before implementation to avoid investing effort in changes that may be rejected.

## Required Environment

To install the shared development variation, an existing [production variation](https://valvoid.com/registry/packages/1/fusion-php-package-manager/docs/installation/standalone) of the package manager is required. For testing, Fusion depends on the [Reflex](https://valvoid.com/registry/packages/110/reflex-php-testing-framework/docs/installation/dependency) testing framework. If you plan to measure code coverage, ensure the optional `xdebug` extension is available and configured.

> [!NOTE]
> Code coverage must be explicitly enabled by setting `xdebug.mode=coverage` in `php.ini` or an `xdebug.ini` configuration file.

## Local Development

Fork the repository into your version control account, clone it to your machine, check out the branch you intend to work on, and run the `replicate` command to reproduce the shared development dependencies:

```bash
fusion replicate
```

Verify that the shared development executable `fusion_dev` works alongside the production executable `fusion`:

```bash
fusion_dev -v
```

For tests, run the configured `units` command from the root directory:

```bash
./reflex units
```

## Pull Request

Each pull request serves as confirmation to transfer ownership of the contributed code to the project and must meet the following criteria:

- Original intellectual property.
- Neutral content, free from political bias, for example.
- Pure PHP without exotic extensions.

> [!NOTE]
> Create an issue before submitting a pull request to facilitate changelog tracking, and include its number in your commit message, such as `Fix whatever ... (#23)`.

Push your changes to your fork and open a pull request against the original repository. Select the appropriate target branch:

- **Bugfixes:** Target the release branch where the bug first occurs.
- **Features:** Target the `main` branch.