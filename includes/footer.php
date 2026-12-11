</main>
<footer class="footer" id="footer">
<div class="container footer-core">
<div>
<a class="navbar-brand" href="<?=e(url('index.php'))?>"><span class="brand-mark">V</span><span>VELOCE<small>DRIVE YOUR WAY</small></span></a>
<p class="mt-3">Straightforward car rentals for the journeys ahead.</p>
<form class="newsletter d-flex" action="<?=e(url('api/newsletter.php'))?>" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label class="visually-hidden" for="footer-newsletter">Email for updates</label><input id="footer-newsletter" name="email" type="email" placeholder="Email for updates" required><button aria-label="Subscribe"><i class="fa-solid fa-arrow-right"></i></button></form>
</div>
<div class="footer-core-links">
<strong>Explore VELOCE</strong>
<a href="<?=e(url('index.php?page=fleet'))?>">Cars</a>
<a href="<?=e(url('index.php?page=dashboard'))?>">My Bookings</a>
<a href="<?=e(url('index.php?page=host'))?>">Host a car</a>
<a href="<?=e(url('index.php?page=cities'))?>">Cities</a>
<a href="<?=e(url('index.php?page=services'))?>">Services</a>
<a href="<?=e(url('index.php?page=gallery'))?>">Gallery</a>
<a href="<?=e(url('index.php?page=blogs'))?>">Stories</a>
</div>
<div class="footer-contact">
<strong>Help &amp; information</strong>
<a href="<?=e(url('index.php?page=help'))?>">Help centre</a>
<a href="<?=e(url('index.php?page=verification'))?>">Driver verification</a>
<a href="<?=e(url('index.php?page=contact'))?>">Contact</a>
<a href="<?=e(url('index.php?page=terms'))?>">Terms</a>
<a href="<?=e(url('index.php?page=privacy'))?>">Privacy</a>
<a href="<?=e(url('admin/'))?>">Admin</a>
<a href="mailto:hello@veloce.example">hello@veloce.example</a>
<a href="tel:+919876543210">+91 98765 43210</a>
</div>
</div>
<div class="container footer-bottom"><span>© <?=date('Y')?> VELOCE</span><span>Simulated bookings · no real payments</span></div>
</footer>
<div class="help-bot" id="help-bot">
<button id="help-bot-toggle" type="button" aria-expanded="false" aria-controls="help-bot-panel"><i class="fa-regular fa-comment-dots"></i><span>Help</span><i class="fa-solid fa-circle bot-online-dot" aria-hidden="true"></i></button>
<section id="help-bot-panel" hidden aria-label="VELOCE quick help">
<header class="bot-header"><div><strong>VELOCE Help</strong><span>Quick answers for your rental</span></div><button id="help-bot-close" type="button" aria-label="Close help"><i class="fa-solid fa-xmark"></i></button></header>
<div class="help-bot-log" id="help-bot-log" aria-live="polite"><div class="bot-entry from-bot"><div class="bot-message">Hi, I can help you find a car, understand booking, verify your licence, or host a car.</div></div><div class="bot-quick-replies"><button type="button" data-quick-question="Find a car">Find a car</button><button type="button" data-quick-question="Host a car">Host a car</button><button type="button" data-quick-question="Help Centre">Help centre</button></div></div>
<form id="help-bot-form"><label class="visually-hidden" for="help-bot-input">Ask VELOCE</label><input id="help-bot-input" autocomplete="off" placeholder="Ask VELOCE…" required><button type="submit" aria-label="Send"><i class="fa-solid fa-arrow-up"></i></button></form>
</section>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?=e(url('assets/js/app.js'))?>" defer></script>
<script src="<?=e(url('assets/js/help-bot.js'))?>" defer></script>
</body>
</html>
