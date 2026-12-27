<?php
declare(strict_types=1);

/*
 * Лабораторная №7. Собственная реализация правила правой руки.
 * Направления: 0=север, 1=восток, 2=юг, 3=запад.
 * Приоритет: направо, прямо, налево, назад.
 */
require __DIR__ . '/maze.php';

function turnRobot(int $direction, int $quarterTurns): int {
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool {
    // Сначала проверяем границы; только потом обращаемся к ячейке.
    return isset($map[$row][$col]) && $map[$row][$col] !== '#';
}

function rightHandStudent(array $maze, int $initialDirection = 1): array {
    if ($initialDirection < 0 || $initialDirection > 3) {
        throw new InvalidArgumentException('Direction must be in range 0..3');
    }

    $grid = $maze['grid'];
    $position = $maze['start'];
    $goal = $maze['goal'];
    $directions = [[-1,0],[0,1],[1,0],[0,-1]];
    $path = [$position];
    $states = [];
    $checks = 0;

    while (true) {
        if ($position === $goal) {
            return ['status'=>'found', 'path'=>$path, 'moves'=>count($path)-1,
                'processed'=>count($states), 'checks'=>$checks];
        }

        // В цикл входит направление: клетка + ориентация — полное состояние.
        $state = $position[0] . ',' . $position[1] . ',' . $initialDirection;
        if (isset($states[$state])) {
            return ['status'=>'cycle', 'path'=>$path, 'moves'=>count($path)-1,
                'processed'=>count($states), 'checks'=>$checks];
        }
        $states[$state] = true;

        $moved = false;
        foreach ([1, 0, -1, 2] as $rotation) {
            $nextDirection = turnRobot($initialDirection, $rotation);
            [$dr, $dc] = $directions[$nextDirection];
            $nextRow = $position[0] + $dr;
            $nextCol = $position[1] + $dc;
            $checks++;

            if (canStep($grid, $nextRow, $nextCol)) {
                $initialDirection = $nextDirection;
                $position = [$nextRow, $nextCol];
                $path[] = $position;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return ['status'=>'trapped', 'path'=>$path, 'moves'=>count($path)-1,
                'processed'=>count($states), 'checks'=>$checks];
        }
    }
}

function readMapFile(string $file): array {
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === false) throw new RuntimeException("Cannot read map: {$file}");
    return $lines;
}

function showRun(string $name, array $lines): void {
    $maze = parseMaze($lines); // единая строгая проверка формата карты
    $student = rightHandStudent($maze, 1);
    $reference = rightHand($maze, 1);
    $breadth = bfs($maze);

    echo "\n=== {$name} ===\n";
    foreach ($lines as $line) echo $line, PHP_EOL;
    echo "Мой алгоритм: status={$student['status']}, moves={$student['moves']}, ";
    echo "processed={$student['processed']}, checks={$student['checks']}\n";
    echo "Пример преподавателя: status={$reference['status']}, moves={$reference['moves']}, ";
    echo "processed={$reference['processed']}, checks={$reference['checks']}\n";
    echo "BFS: status={$breadth['status']}, moves=" .
        ($breadth['moves'] === null ? 'null' : $breadth['moves']) .
        ", processed={$breadth['processed']}, checks={$breadth['checks']}\n";

    if ($student['status'] !== $reference['status'] ||
        $student['moves'] !== $reference['moves'] ||
        $student['checks'] !== $reference['checks']) {
        throw new RuntimeException("Student implementation differs from teacher example on {$name}");
    }
    echo "Сверка с примером преподавателя: совпадает.\n";
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    foreach (examples() as $name => $lines) showRun($name, $lines);
    showRun('Индивидуальная карта variant-6', readMapFile(__DIR__ . '/variants/variant-6.txt'));
}
