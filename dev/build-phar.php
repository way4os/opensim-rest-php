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
 * If creating an archive is disabled by phar.readonly, unset it in php.ini or run it as above.
 **/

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
// The code only, not the development tools (vendor, tests, dev) nor what a build left in the folder
$phar->buildFromDirectory($baseDir, '#^(?!.*/(vendor|tests|dev|build|dist|tmp|bin)/).*\.php$#');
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
