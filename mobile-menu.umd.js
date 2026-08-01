;(function () {
  try {
    const React = window.React;
    const ReactDOM = window.ReactDOM;
    const Motion = window.Motion || window['framer-motion'] || {};
    const motion = Motion.motion;
    const AnimatePresence = Motion.AnimatePresence || (Motion as any && Motion.AnimatePresence);
    if (!React || !ReactDOM || !motion || !AnimatePresence) {
      console.warn('React/ReactDOM/Motion not available for mobile-menu.umd.js');
      return;
    }

    const { useState, useEffect } = React;

    function MobileMenuComponent() {
      const [isOpen, setIsOpen] = useState(false);

      useEffect(() => {
        window.__reactMobileMenu = true;
        window.openMobileMenu = () => setIsOpen(true);
        window.closeMobileMenu = () => setIsOpen(false);
        const openers = Array.from(document.querySelectorAll('.mobile-menu-button, #mobile-menu-btn'));
        function onOpen(e) { try { e.preventDefault && e.preventDefault(); } catch (e) {} setIsOpen(true); }
        openers.forEach(b => b.addEventListener('click', onOpen));
        return () => {
          openers.forEach(b => b.removeEventListener('click', onOpen));
          try { delete window.__reactMobileMenu; } catch (e) {}
        };
      }, []);

      const menuVariants = {
        closed: { x: '100%', transition: { type: 'tween', ease: [0.76, 0, 0.24, 1], duration: 0.5 } },
        open: { x: '0%', transition: { type: 'tween', ease: [0.76, 0, 0.24, 1], duration: 0.5 } }
      };

      const linkVariants = {
        closed: { x: 50, opacity: 0 },
        open: (i) => ({ x: 0, opacity: 1, transition: { delay: 0.2 + (i * 0.1), duration: 0.4, ease: 'easeOut' } })
      };

      const links = [
        { name: 'Home', href: 'index.html#home' },
        { name: 'Services', href: 'index.html#services' },
        { name: 'Our Team', href: 'our-team.html' },
        { name: 'Pricing', href: 'index.html#pricing' },
        { name: 'Portfolio', href: 'index.html#gallery' },
        { name: 'Contact', href: 'index.html#contact' }
      ];

      return React.createElement(AnimatePresence, null,
        isOpen ? React.createElement(motion.div, { initial: 'closed', animate: 'open', exit: 'closed', variants: menuVariants, className: 'fixed inset-0 bg-brand-black z-[99999] flex flex-col justify-center items-center pointer-events-auto' },
          React.createElement('button', { onClick: () => setIsOpen(false), className: 'absolute top-8 right-8 text-white p-2 hover:text-brand-gold transition-colors' },
            React.createElement('i', { className: 'fa-solid fa-xmark text-3xl' })
          ),
          React.createElement('nav', { className: 'flex flex-col gap-8 text-center' },
            links.map((link, i) => React.createElement(motion.a, { key: i, custom: i, variants: linkVariants, href: link.href, onClick: () => setIsOpen(false), className: 'font-display text-4xl text-white hover:text-brand-gold transition-colors italic' }, link.name))
          ),
          React.createElement(motion.div, { initial: { opacity: 0 }, animate: { opacity: 1, transition: { delay: 0.6 } }, className: 'absolute bottom-12 text-center' },
            React.createElement('div', { className: 'text-brand-gold text-xs font-bold uppercase tracking-[0.25em] mb-2' }, 'Follow Us'),
            React.createElement('div', { className: 'flex gap-6 text-gray-400 justify-center' },
              React.createElement('a', { href: 'https://www.instagram.com/bj_media_works_/', target: '_blank', rel: 'noopener noreferrer', className: 'hover:text-brand-gold text-xl' }, React.createElement('i', { className: 'fa-brands fa-instagram' })),
              React.createElement('a', { href: 'https://www.youtube.com/@BJMEDIAWORKS11', target: '_blank', rel: 'noopener noreferrer', className: 'hover:text-brand-gold text-xl' }, React.createElement('i', { className: 'fa-brands fa-youtube' }))
            )
          )
        ) : null
      );
    }

    // Mount
    try {
      const root = document.createElement('div');
      root.id = 'react-mobile-menu-root';
      document.body.appendChild(root);
      if (ReactDOM.createRoot) {
        ReactDOM.createRoot(root).render(React.createElement(MobileMenuComponent));
      } else {
        ReactDOM.render(React.createElement(MobileMenuComponent), root);
      }
    } catch (e) {
      console.error('Failed to mount React mobile menu (UMD)', e);
    }
  } catch (err) {
    console.error('mobile-menu.umd.js error', err);
  }
})();
