<?php

namespace Tests\Base\Drive;

use Base\Database\Repository\Repositories;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/drive 2.2 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the bundle on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). Its entities are discovered (src/Entity), omnibridge:schema:create makes their
 * tables, a share group is written and read back through the repositories, and no class of doctrine/orm is loaded.
 */
final class WithoutDoctrineTest extends TestCase
{
    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheDriveRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        WithoutPackages::install();
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $kernel = new PackageKernel([\League\FlysystemBundle\FlysystemBundle::class, \Base\Drive\DriveBundle::class], ['flysystem' => ['storages' => ['local.share' => ['adapter' => 'local', 'options' => ['directory' => sys_get_temp_dir().'/drive-without-doctrine-share']], 'local.cache' => ['adapter' => 'local', 'options' => ['directory' => sys_get_temp_dir().'/drive-without-doctrine-cache']]]]], name: 'drive-without-doctrine');
        $kernel->clean();
        // The share's path is the site's (ShareController: the key app.share of config/routes_paths.yaml).
        @mkdir($kernel->getProjectDir().'/config', 0777, true);
        file_put_contents($kernel->getProjectDir().'/config/routes_paths.yaml', "app.share:\n    fr: /cloud/{path}\n    en: /cloud/{path}\n");
        // Read while the container compiles, before BaseBundle::boot() says where the project is.
        \Base\Service\Locator::setProjectDir($kernel->getProjectDir());
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));

        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['shareGroup', 'sharedPath', 'shareTask'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $repositories = $container->get(Repositories::class);
        $unitOfWork->persist(new \Base\Drive\Entity\ShareGroup('Teachers'));
        $unitOfWork->flush();
        $unitOfWork->clear();
        self::assertSame('Teachers', $repositories->of(\Base\Drive\Entity\ShareGroup::class)->findOneBy(['name' => 'Teachers'])?->getName());

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
