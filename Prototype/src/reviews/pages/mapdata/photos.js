DG.page('mapdata/photos', function(root){
  var CDN = 'https://cdn.jsdelivr.net/gh/webdailygrow/reviews@main/';
  var tiles = '';
  for(var i=0;i<12;i++){
    var img = CDN + ((i%8)+1) + '.webp';
    tiles += '<div style="position:relative;aspect-ratio:1;border-radius:10px;overflow:hidden;background:#dfe4ee center/cover no-repeat;background-image:url('+img+')">'
      + '<span style="position:absolute;top:6px;left:6px;background:#111a;backdrop-filter:blur(2px);color:#fff;font-size:10px;font-weight:600;padding:2px 7px;border-radius:999px">Опубликовано</span>'
      + '</div>';
  }
  root.querySelector('#ph-grid').innerHTML = tiles;
});
