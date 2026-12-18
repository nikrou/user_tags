DIST=.dist
PLUGIN_NAME=$(shell basename `pwd`)
VERSION=$(shell grep "Version:" ./main.inc.php| sed -e 's/.*: //')
TARGET=../target
COMPOSER=composer

.DEFAULT_GOAL := help
.PHONY: help assets config dist clean

assets: ## build JavaScript and CSS files
	cd assets && npm ci && npm run build

config: clean assets ## prepare environment for building archive
	mkdir -p $(DIST)/$(PLUGIN_NAME)
	cp -pr admin.php composer.json composer.lock BUGS CHANGELOG.md README.md COPYING css src js language \
	main.inc.php maintain.class.php template $(DIST)/$(PLUGIN_NAME)/
	find $(DIST) -name '*~' -exec rm \{\} \;
	$(COMPOSER) install --no-dev --optimize-autoloader --no-scripts -d $(DIST)/$(PLUGIN_NAME)
	rm $(DIST)/$(PLUGIN_NAME)/composer.json $(DIST)/$(PLUGIN_NAME)/composer.lock

dist: config ## create compressed archive
	cd $(DIST); \
	mkdir -p $(TARGET); \
	rm -f $(TARGET)/$(PLUGIN_NAME)-$(VERSION).zip; \
	zip -v -r9 $(TARGET)/$(PLUGIN_NAME)-$(VERSION).zip $(PLUGIN_NAME); \
	cd ..

clean: ## clean dist directory
	rm -fr $(DIST)

help:
	@grep -E '(^[a-zA-Z0-9_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "; printf "\n  \033[33mUsage:\033[0m\n    make \033[32m[target]\033[0m\n\n"}; {printf "  \033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m## /[33m/'
