<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the mandatory author name to tasks';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE task ADD author_name VARCHAR(128) NOT NULL DEFAULT 'Unknown'");
        $this->addSql('ALTER TABLE task ALTER author_name DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task DROP author_name');
    }
}
