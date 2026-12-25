<?php

declare(strict_types=1);

include_once __DIR__ . '/WakeUpManagerTestCase.php';

// Referenzen der zentralen Aktionen: Ziele der Start- und Ausschalt-Aktionen sowie Lautstärkevariablen.
class ReferenceTest extends WakeUpManagerTestCase
{
    public function testReferencesFollowConfiguration(): void
    {
        [$light, $player, $volume] = [IPS_CreateVariable(0), IPS_CreateVariable(0), IPS_CreateVariable(1)];
        $id = IPS_CreateInstance(self::ACTIONS_MODULE);
        IPS_SetProperty($id, 'ActionsLight', json_encode([
            ['ID' => 'L', 'Name' => 'Light', 'Action' => $this->action($light)],
            ['ID' => 'S', 'Name' => 'Same target', 'Action' => $this->action($light)],
            ['ID' => 'O', 'Name' => 'Own instance', 'Action' => $this->action($id)]
        ]));
        IPS_SetProperty($id, 'ActionsMedia', json_encode([[
            'ID' => 'M', 'Name' => 'Radio', 'Action' => $this->action($player), 'StopAction' => $this->action($player), 'VolumeVariable' => $volume
        ]]));
        IPS_ApplyChanges($id);
        $this->assertEqualsCanonicalizing([$light, $player, $volume], $this->references($id));

        IPS_SetProperty($id, 'ActionsMedia', '[]');
        IPS_ApplyChanges($id);
        $this->assertSame([$light], $this->references($id));
    }

    public function testUnusableEntriesAreIgnored(): void
    {
        $light = IPS_CreateVariable(0);
        $id = IPS_CreateInstance(self::ACTIONS_MODULE);
        IPS_SetProperty($id, 'ActionsHeating', '{broken');
        IPS_SetProperty($id, 'ActionsLight', json_encode([
            'text',
            ['ID' => 'A', 'Action' => '{broken'],
            ['ID' => 'B', 'Action' => '{"actionID":"x","parameters":[]}'],
            ['ID' => 'C', 'Action' => '{"actionID":"x","parameters":"y"}'],
            ['ID' => 'D', 'Action' => '{"actionID":"x","parameters":{"TARGET":"y"}}', 'VolumeVariable' => null],
            ['ID' => 'L', 'Action' => $this->action($light)]
        ]));
        IPS_ApplyChanges($id);

        $this->assertSame([$light], $this->references($id));
    }

    private function action(int $target): string
    {
        return json_encode(['actionID' => self::RECORD_ACTION, 'parameters' => ['TARGET' => $target]]);
    }

    private function references(int $id): array
    {
        return array_values(IPS\InstanceManager::getInstanceInterface($id)->GetReferenceList());
    }
}
