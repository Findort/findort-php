# Releasing

1. On a branch: move the entries under "Unreleased" in `CHANGELOG.md` to a new version and
   set `VERSION` in `src/Findort.php` (it goes into the User-Agent). Open a pull request and merge it.
2. Tag the merge commit on `main` and push the tag:

   ```bash
   git checkout main && git pull
   git tag v1.0.0 && git push origin v1.0.0
   ```

3. The workflow **Release** checks that the tag matches `Findort::VERSION`, runs the tests and
   creates the GitHub Release from the changelog. Packagist picks up the tag by itself.

`composer.json` has no `version` field on purpose: Composer takes it from the tag.
A published version never changes. Fix mistakes with a new patch version.
