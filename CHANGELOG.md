# Changelog

## 2.2.0

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2). Nothing changes in its code.

- `doctrine/orm` and `doctrine/doctrine-bundle` leave `require` (they stay in `require-dev` for the Doctrine half of
  the suite). A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent` - both suggested. `doctrine/collections` (the entities' collections, no ORM) is required; `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`: the
  entities are discovered (`src/Entity`) on either persistence.
- Tested without Doctrine: `tests/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's
  namespaces absent, makes the schema with `omnibridge:schema:create` and writes and reads a record.

## 2.0.0

omnibase/drive: a shared drive for an omnibase site - folders and files shared by audience and group, tags, downloads counted, retention - on omnisense/omnibase 7.0's agnostic repositories (the finder language), any persistence behind them: the download counters are counted, moved and deleted with updateBy(), Change and deleteBy(), each query written once and compiled by omnibridge/doctrine or omnibridge/eloquent; writes go through the unit of work.
