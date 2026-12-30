const pluginDate = require("eleventy-plugin-date");
const syntaxHighlight = require("@11ty/eleventy-plugin-syntaxhighlight");
const { DateTime } = require("luxon");
const { spawn } = require("child_process");
const fs = require("fs");
const path = require("path");

// Inline a Bootstrap Icons SVG, e.g. {% icon "github" %}. Any icon name from
// https://icons.getbootstrap.com works; an unknown name fails the build.
function icon(name) {
	const file = path.join(__dirname, "node_modules/bootstrap-icons/icons", `${name}.svg`);
	if (!/^[a-z0-9-]+$/.test(name) || !fs.existsSync(file)) {
		throw new Error(`Unknown Bootstrap icon: "${name}"`);
	}
	return fs.readFileSync(file, "utf8")
		.replace(/\s*\n\s*/g, "")
		.replace(/ width="16" height="16"/, "")
		.replace("<svg ", '<svg aria-hidden="true" focusable="false" ');
}

async function openBrowserWhenReady(url) {
	for (let tries = 0; tries < 30; tries++) {
		try {
			await fetch(url);
			break;
		} catch {
			await new Promise((resolve) => setTimeout(resolve, 500));
		}
	}
	const [command, args] = {
		win32: ["cmd", ["/c", "start", "", url]],
		darwin: ["open", [url]],
	}[process.platform] || ["xdg-open", [url]];
	spawn(command, args, { stdio: "ignore", detached: true }).unref();
}

module.exports = (config) => {

	// Site-wide Apache config (redirects, compression, caching)
	config.addPassthroughCopy("src/.htaccess");
	config.addPassthroughCopy( "src/assets");
	config.addPassthroughCopy( "src/resources");

	config.addPassthroughCopy("src/playground/service-unavailable/logueworks");
	config.addPassthroughCopy("src/playground/service-unavailable/revealmr");
	config.addPassthroughCopy("src/playground/service-unavailable/revealmr-dvd");
	config.addPassthroughCopy("src/playground/service-unavailable/revealmr2");
	// Only the HTML: sidewalk.png is already copied via the "png" template format,
	// and copying it twice fails on a clean build (EPERM on Windows)
	config.addPassthroughCopy("src/playground/service-unavailable/sidewalk/index.html");

	// Skip local credentials and files the server doesn't need
	config.addPassthroughCopy("src/playground/weight-tracker", {
		filter: ["**/*", "!config.php", "!config.example.php", "!*.scss"]
	});

	config.addPlugin(pluginDate);
	config.addPlugin(syntaxHighlight);

	// Reload the dev server when webpack rebuilds main.js / main.css
	config.setServerOptions({
		watch: ["dist/main.js", "dist/main.css"],
	});

	// Open the site in the default browser once per `npm start`. Runs in the
	// background (not awaited) because the server only starts after this event,
	// then waits up to 15 seconds for the server to answer before opening.
	let browserOpened = false;
	config.on("eleventy.after", ({ runMode }) => {
		if (runMode !== "serve" || browserOpened) return;
		browserOpened = true;
		openBrowserWhenReady("http://localhost:8080/");
	});

	config.addShortcode("icon", icon);

	config.addFilter("shortDate", (dateObj) => {
		return DateTime.fromJSDate(dateObj).toFormat("LLL yyyy");
	});

	config.setDataDeepMerge(true);

	config.setTemplateFormats(["md", "njk", "png", "jpeg", "gif", "webp"]);

	return {
		dir: {
			input: "src",
			output: "dist"
		}
	};
};
