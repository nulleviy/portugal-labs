const mix = require('laravel-mix');
const path = require('path');

mix.js('resources/js/app.js', 'public/js')
   .sass('resources/scss/app.scss', 'public/css', {
       sassOptions: { silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'] },
   })
   .webpackConfig({
       plugins: [{
           apply(compiler) {
               compiler.hooks.afterCompile.tap('WatchBlade', compilation => {
                   compilation.contextDependencies.add(path.resolve('resources/views'));
               });
           },
       }],
   })
   .version();

