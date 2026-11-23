---
title: Installation
order: 10
---

# Installation

## The bundle

```bash
composer require omnipack/drive
```

```php
// config/bundles.php
return [
    // ...
    Base\BaseBundle::class => ['all' => true],
    Base\Drive\DriveBundle::class => ['all' => true],
];
```

`DriveBundle` aliases `Base\Drive\Entity\*` to `App\Entity\Drive\*` and the repositories to
`App\Repository\Drive\*` unless the application declares its own classes there; its `templates/`
is `@Drive`, its `translations/` add the `share.*` and `drive.admin.*` keys to the `messages`
domain.

## The persistence

Since 2.2 the bundle requires no Doctrine package: the persistence is the site's choice. With
`omnibridge/doctrine` (the site requires `doctrine/orm` and `doctrine/doctrine-bundle` itself), the tables come
from a migration; with `omnibridge/eloquent`, from the entities' description - `bin/console omnibridge:schema:create`
on an empty database, `bin/console omnibridge:schema:update --force` after an upgrade. The entities (`src/Entity`) are
found by themselves on either.

## The routes

```yaml
# config/routes.yaml
drive_controller:
    resource: "@DriveBundle/src/Controller"
    type: attribute
    prefix: /
```

The page's path is the site's: the key `app.share` of `config/routes_paths.yaml` (omnibase's
localized route paths), which the bundle's controller requires. Its routes are named `app_share`
(GET: a folder, a file, `?preview`, `?download`, `?zip`, `?q`) and `app_share_manage` (POST: the
team's actions and a workspace's). The back office's Google Drive page is `/admin/drive`
(`app_admin_drive`, with omnipack/admin and google/apiclient).

```yaml
# config/routes_paths.yaml
app.share:
    fr: /cloud/{path}
    en: /cloud/{path}
```

## The storage

The files are on a flysystem storage of the site's, `local.share` by default
(`drive.local_storage`), never under `public/`: they are read through the controller, which asks
the voter. Give the tests a folder of their own:

```yaml
flysystem:
    storages:
        local.share:
            local:
                directory: '%kernel.project_dir%/var/storage/share'

when@test:
    flysystem:
        storages:
            local.share:
                local:
                    directory: '%kernel.project_dir%/var/storage/share-test'
```

The service `drive.storage` (alias `documents.storage`) is that storage, or the site's Google
Drive folder once connected ([Google Drive](google-drive.md)).

## The tables

`sharedPath` (what the team says of a path), `sharedPathMember` (its people), `shareTask` (a
workspace's tasks), `shareDownload` (download counts), `shareGroup` and `shareGroupMember`,
`sharedPathGroup`, `sharePersonalTag` (with `drive.personal_tags`), `shareRetention` (the retention
log, with `drive.retention`). The names are fixed (`#[ORM\Table]`): a site
that had its own copy of these entities keeps its tables and their rows. The people are accounts
of `App\Entity\User`, as in the core's own entities. Generate the application's migration:

```bash
bin/console make:migration
bin/console doctrine:migrations:migrate
```
