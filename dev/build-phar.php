#!/usr/bin/env php
<?php
/**
 * Build the standalone executable of the client, a phar of the code of a folder.
 *
 *   php -d phar.readonly=off dev/build-phar.php [SOURCE] [OUTPUT] [VERSION]
 *
 * SOURCE   the folder of the code (default: this project), as the build stages it from the last commit
 * OUTPUT   the executable made (default: SOURCE/bin/opensim-rest-cli)
 * VERSION  the version it says with --version, when no package installed it (kept in the phar as .build-version)
 *
 *   php dev/build-phar.php --same PHAR OTHER     whether two executables hold the same code (their version left aside): 0, else 1
 *
 * If creating an archive is disabled by phar.readonly, unset it in php.ini or run it as above.
 **/

if (($argv[1] ?? '') === '--same') {
    // Each read in a process of its own: two executables have the same alias, a process opens only one of them
    $code = function ($file) {
        if (!is_file($file)) {
            return null;
        }
        $read = 'copy($argv[1], $c = sys_get_temp_dir() . "/opensim-rest-cli-" . getmypid() . ".phar"); $f = [];'
            . ' foreach (new RecursiveIteratorIterator(new Phar($c)) as $e) { $n = preg_replace("#^phar://.*?\\.phar/#", "", $e->getPathname());'
            . ' ".build-version" === $n || $f[$n] = md5_file($e->getPathname()); } unlink($c); ksort($f); echo json_encode($f);';

        return json_decode((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($read) . ' ' . escapeshellarg($file)), true);
    };
    $a = $code($argv[2] ?? '');
    exit(is_array($a) && $a !== [] && $a === $code($argv[3] ?? '') ? 0 : 1);
}

$baseDir = rtrim($argv[1] ?? dirname(__DIR__), '/');
$execName = 'opensim-rest-cli';
$executable = $argv[2] ?? "$baseDir/bin/$execName";
$version = $argv[3] ?? '';
$pharFile = $executable . '.phar';

is_dir(dirname($executable)) || mkdir(dirname($executable), 0755, true);
is_file($pharFile) && unlink($pharFile);

// Create a new Phar archive
$phar = new Phar($pharFile, 0, "$execName.phar");

// Start buffering for Phar creation
$phar->startBuffering();

// Add files to the Phar archive
// The code only, by its path in the folder: not the development tools (vendor, tests, dev) nor what a build left there
$files = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS)) as $file) {
    $relative = substr($file->getPathname(), strlen($baseDir) + 1);
    if ('.php' === substr($relative, -4) && !preg_match('#^(vendor|tests|dev|build|dist|tmp|bin)/#', $relative)) {
        $files[$relative] = $file->getPathname();
    }
}
ksort($files);
$phar->buildFromIterator(new ArrayIterator($files));
if ('' !== $version) {
    $phar->addFromString('.build-version', $version . "\n");
}

// Set the default stub for the Phar archive
$defaultStub = $phar->createDefaultStub('opensim-rest-cli.php');

// Customize the stub if needed
$stub = "#!/usr/bin/env php\n" . $defaultStub;

// Set the custom stub
$phar->setStub($stub);

// Compress the Phar file using gzip compression
$phar->compressFiles(Phar::GZ);

// Stop buffering and write the Phar archive to disk
$phar->stopBuffering();

// Rename the Phar file to remove the extension
rename($pharFile, $executable);

// Set executable permissions on the renamed file
chmod($executable, 0755);

echo "Executable file created: $executable\n";
