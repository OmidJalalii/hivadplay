<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
abstract class TestCase extends BaseTestCase {
    public function createApplication(){
        $app=parent::createApplication();
        $db=$app['config']->get('database.connections.mysql');
        if(!$app->environment('testing')||$app['config']->get('database.default')!=='mysql'||$db['database']!=='hivadplay_v2_test'||!in_array($db['host'],['127.0.0.1','localhost'],true)||!empty($db['url'])||!empty($db['unix_socket']))throw new \RuntimeException('Tests may use only the isolated local hivadplay_v2_test database.');
        return $app;
    }
}
