 <!-- Hero Section Ultra-Moderne -->
   <section class="hero">
       <div class="floating-shapes">
           <div class="shape"></div>
           <div class="shape"></div>
           <div class="shape"></div>
       </div>
       
       <div class="hero-content">
           <div class="logo-container">
               <img src="assets/images/logo.jpg" alt="Logo RICHE MEDICAL" class="custom-logo">
           </div>
           
           <h1 class="brand-name">RICHE MEDICAL</h1>
           <p class="tagline">Excellence médicale • Soins personnalisés • Votre santé, notre priorité absolue</p>
           
           <a href="#appointment" class="cta-button">Prendre rendez-vous maintenant</a>
       </div>
   </section>

   <!-- Services Section Premium -->
   <section class="section">
       <div class="container">
           <div class="section-header" data-aos="fade-up">
               <h2 class="section-title">Nos Services Médicaux d'Excellence</h2>
               <p class="section-subtitle">
                Des services de santé simples, utiles et accessibles : prise de glycémie, mesure de la tension artérielle et conseils nutritionnels.
               </p>
           </div>
           
           <div class="services-grid">
               <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                   <div class="service-image" style="background-image: url('https://www.pharma-gdd.com/media/cache/resolve/advice_original/adobestock-268469870-light.jpg');"></div>
                   <div class="service-content">
                       <h3 class="service-title">🩺 Mesure de Tension Artérielle</h3>
                       <p class="service-description">
                           Surveillance cardiovasculaire complète avec équipements de pointe. Détection précoce de l'hypertension et conseils personnalisés pour maintenir une pression artérielle optimale et prévenir les complications cardiovasculaires.
                       </p>
                   </div>
               </div>
               
               <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                   <div class="service-image" style="background-image: url('https://www.macsf.fr/var/macsf/storage/images-versioned/images/7/0/3/4/944307-20-fre-FR/Glycemie_615.jpg');"></div>
                   <div class="service-content">
                       <h3 class="service-title">🩸 Contrôle de Glycémie</h3>
                       <p class="service-description">
                           Dépistage et suivi complet du diabète avec technologies avancées. Analyse précise de votre taux de glucose sanguin, conseils nutritionnels spécialisés et plan de gestion personnalisé pour un contrôle optimal.
                       </p>
                   </div>
               </div>
               
               <div class="service-card" data-aos="fade-up" data-aos-delay="300">
                   <div class="service-image" style="background-image: url('https://images.unsplash.com/photo-1498837167922-ddd27525d352?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80');"></div>
                   <div class="service-content">
                       <h3 class="service-title">🥗 Conseils Nutritionnels Personnalisés</h3>
                       <p class="service-description">
                           Programmes nutritionnels sur mesure élaborés par nos experts. Évaluation complète de vos habitudes alimentaires, plans de repas adaptés à vos objectifs de santé et suivi régulier pour des résultats durables.
                       </p>
                   </div>
               </div>
           </div>
       </div>
   </section>

   <!-- Form Section Ultra-Premium -->
   <section id="appointment" class="form-section">
       <div class="container">
           <div class="form-container" data-aos="fade-up">
               
               <?php if ($show_message): ?>
                   <div class="alert alert-<?= $message_type ?>" id="status-message">
                       <?= $message_content ?>
                   </div>
               <?php endif; ?>
               
               <div class="alert alert-info">
                   <h4>🏥 Informations importantes pour votre rendez-vous :</h4>
                   <ul style="margin: 1rem 0 0 2rem; line-height: 1.8;">
                       <li><strong>Confirmation rapide :</strong> Réponse sous 2h en période ouvrée</li>
                       <li><strong>Vérifiez vos emails :</strong> Pensez à consulter vos spams</li>
                       <li><strong>Urgences :</strong> Contactez-nous au <strong>+33 1 XX XX XX XX</strong></li>
                       <li><strong>Préparation :</strong> Apportez vos derniers résultats médicaux</li>
                   </ul>
               </div>
               
               <form id="contact-form" action="" method="POST">
                   <div class="form-header">
                       <h2 class="form-title">Réservez Votre Consultation</h2>
                       <p class="form-subtitle">Remplissez ce formulaire sécurisé pour programmer votre rendez-vous médical personnalisé avec nos spécialistes</p>
                   </div>
                   
                   <div class="form-grid">
                       <div class="form-group">
                           <label class="form-label" for="name">👤 Nom complet *</label>
                           <input type="text" id="name" name="from_name" class="form-input" required placeholder="Votre nom et prénom complets" autocomplete="name">
                       </div>
                       
                       <div class="form-group">
                           <label class="form-label" for="email">📧 Adresse email *</label>
                           <input type="email" id="email" name="from_email" class="form-input" required placeholder="votre.email@exemple.com" autocomplete="email">
                       </div>
                       
                       <div class="form-group">
                           <label class="form-label" for="phone">📞 Numéro de téléphone *</label>
                           <input type="tel" id="phone" name="phone" class="form-input" required placeholder="+33 6 12 34 56 78" autocomplete="tel">
                       </div>
                       
                       <div class="form-group">
                           <label class="form-label" for="service">🏥 Service médical souhaité *</label>
                           <select id="service" name="service" class="form-input" required>
                               <option value="">-- Sélectionnez votre service --</option>
                               <option value="Tension artérielle">🩺 Mesure de tension artérielle</option>
                               <option value="Glycémie">🩸 Contrôle de glycémie</option>
                               <option value="Conseils nutrition">🥗 Conseils nutritionnels</option>
                               <option value="Autre">🏥 Consultation générale</option>
                           </select>
                       </div>
                       
                       <div class="form-group full-width">
                           <label class="form-label" for="date">📅 Date et heure préférées (optionnel)</label>
                           <input type="datetime-local" id="date" name="date" class="form-input" min="<?= date('Y-m-d\TH:i') ?>">
                           <small style="color: var(--gray-500); font-size: 0.9rem; margin-top: 0.5rem; display: block;">
                               💡 Si non spécifiée, nous vous proposerons des créneaux disponibles
                           </small>
                       </div>
                       
                       <div class="form-group full-width">
                           <label class="form-label" for="message">💬 Détails de votre demande *</label>
                           <textarea id="message" name="message" class="form-input form-textarea" placeholder="Décrivez vos symptômes, préoccupations de santé, antécédents médicaux pertinents ou toute information importante pour votre consultation..." required></textarea>
                       </div>
                   </div>
                   
                   <button type="submit" class="submit-btn" id="submit-btn">
                       <span id="btn-text">🚀 Confirmer mon rendez-vous</span>
                   </button>
                   
                   <p style="text-align: center; margin-top: 1.5rem; color: var(--gray-500); font-size: 0.9rem; line-height: 1.6;">
                       🔒 Vos données personnelles sont protégées et traitées en conformité avec le RGPD.<br>
                       En soumettant ce formulaire, vous acceptez d'être contacté pour la gestion de votre rendez-vous.
                   </p>
               </form>
           </div>
       </div>
   </section>