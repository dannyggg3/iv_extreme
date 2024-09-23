const mix = require("laravel-mix");

mix.js("resources/js/app.js", "public/js")
    .postCss("resources/css/app.css", "public/css", [
        require("postcss-import"),
        require("tailwindcss"),
        require("autoprefixer"),
    ])
    .browserSync({
        proxy: "http://localhost:8000", // Cambia la URL para que apunte a localhost:8000
        files: [
            "app/**/*.php",
            "resources/views/**/*.php",
            "resources/js/**/*.js",
            "resources/css/**/*.css",
            "routes/**/*.php",
        ],
    });
