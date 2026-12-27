<?php

namespace TheCodingMachine\GraphQLite\Bundle\Tests\ApcuFixtures;

use stdClass;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\Query;

final class ProjectController
{
    #[Query]
    public function projectName(#[Autowire] stdClass $project): string
    {
        return $project->name;
    }
}
