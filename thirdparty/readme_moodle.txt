GuardVid player 3.17.1 (MIT License)

guardvideo-player.min.js is the file that students load. It is
dist/vanilla/guardvideo-player.min.js of the npm package
@guardvideo/player-sdk 3.17.1, unchanged.

guardvideo-player.js is the same player before it was minified. No page loads it.
To make the minified file from it, run this in this folder. It needs Node.js:

npx terser@5.51.4 guardvideo-player.js --compress passes=2,drop_debugger=true --mangle toplevel=true --format comments=false

The player includes hls.js 1.6.15 (Apache License 2.0) and @noble/hashes 1.8.0
(MIT License).

To update, replace both files, then change the version here, in
thirdpartylibs.xml and in classes/local/player.php.
