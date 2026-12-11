</div><!-- /main -->

<script>
var sb = document.getElementById('sidebar'), ov = document.getElementById('ov');
document.getElementById('burger').onclick = function(){ sb.classList.toggle('open'); ov.classList.toggle('show'); };
ov.onclick = function(){ sb.classList.remove('open'); ov.classList.remove('show'); };
</script>
</body>
</html>