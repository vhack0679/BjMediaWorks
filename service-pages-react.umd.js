;(function () {
  try {
    var React = window.React;
    var ReactDOM = window.ReactDOM;
    var Motion = window.Motion || window.framerMotion || window.motion || window['framer-motion'];
    if (!React || !ReactDOM || !Motion || !Motion.motion || !Motion.AnimatePresence) {
      console.warn('React/ReactDOM/Framer Motion not available for service-pages-react.umd.js');
      return;
    }

    var motion = Motion.motion;
    var AnimatePresence = Motion.AnimatePresence;
    var useState = React.useState;
    var useEffect = React.useEffect;

    function MobileMenu(_ref) {
      var isOpen = _ref.isOpen;
      var setIsOpen = _ref.setIsOpen;
      var menuVariants = {
        closed: {
          x: '100%',
          transition: {
            type: 'tween',
            ease: [0.76, 0, 0.24, 1],
            duration: 0.5
          }
        },
        open: {
          x: '0%',
          transition: {
            type: 'tween',
            ease: [0.76, 0, 0.24, 1],
            duration: 0.5
          }
        }
      };
      var linkVariants = {
        closed: { x: 50, opacity: 0 },
        open: function open(i) {
          return {
            x: 0,
            opacity: 1,
            transition: {
              delay: 0.2 + i * 0.1,
              duration: 0.4,
              ease: 'easeOut'
            }
          };
        }
      };
      var links = [
        { name: 'Home', href: 'index.html#home' },
        { name: 'Services', href: 'index.html#services' },
        { name: 'Our Team', href: 'our-team.html' },
        { name: 'Pricing', href: 'index.html#pricing' },
        { name: 'Portfolio', href: 'index.html#gallery' },
        { name: 'Contact', href: 'index.html#contact' }
      ];
      return React.createElement(AnimatePresence, null,
        isOpen ? React.createElement(motion.div, {
          initial: 'closed',
          animate: 'open',
          exit: 'closed',
          variants: menuVariants,
          className: 'fixed inset-0 bg-brand-black z-[200] flex flex-col justify-center items-center pointer-events-auto',
          style: { backgroundColor: '#000' }
        },
          React.createElement('button', {
            onClick: function onClick() { return setIsOpen(false); },
            className: 'absolute top-8 right-8 text-white p-2 hover:text-brand-gold transition-colors'
          }, React.createElement('i', { className: 'fa-solid fa-xmark text-3xl' })),

          React.createElement('nav', { className: 'flex flex-col gap-8 text-center' },
            links.map(function (link, i) {
              return React.createElement(motion.a, {
                key: i,
                custom: i,
                variants: linkVariants,
                href: link.href,
                onClick: function onClick() { return setIsOpen(false); },
                className: 'font-display text-4xl text-white hover:text-brand-gold transition-colors italic'
              }, link.name);
            })
          ),

          React.createElement(motion.div, {
            initial: { opacity: 0 },
            animate: { opacity: 1, transition: { delay: 0.6 } },
            className: 'absolute bottom-12 text-center'
          },
            React.createElement('div', { className: 'text-brand-gold text-xs font-bold uppercase tracking-[0.25em] mb-2' }, 'Follow Us'),
            React.createElement('div', { className: 'flex gap-6 text-gray-400 justify-center' },
              React.createElement('a', { href: 'https://www.instagram.com/bj_media_works_/', target: '_blank', rel: 'noopener noreferrer', className: 'hover:text-brand-gold text-xl' }, React.createElement('i', { className: 'fa-brands fa-instagram' })),
              React.createElement('a', { href: 'https://www.youtube.com/@BJMEDIAWORKS11', target: '_blank', rel: 'noopener noreferrer', className: 'hover:text-brand-gold text-xl' }, React.createElement('i', { className: 'fa-brands fa-youtube' }))
            )
          )
        ) : null
      );
    }

    function ServiceHeader() {
      var _useState = useState(false),
          isOpen = _useState[0],
          setIsOpen = _useState[1];
      var links = [
        { name: 'Home', href: 'index.html#home' },
        { name: 'Services', href: 'index.html#services' },
        { name: 'Our Team', href: 'our-team.html' },
        { name: 'Pricing', href: 'index.html#pricing' },
        { name: 'Portfolio', href: 'index.html#gallery' },
        { name: 'Contact', href: 'index.html#contact' }
      ];
      useEffect(function () {
        document.body.classList.add('react-nav-mounted');
        return function () {
          document.body.classList.remove('react-nav-mounted');
        };
      }, []);
      return React.createElement(React.Fragment, null,
        React.createElement(MobileMenu, { isOpen: isOpen, setIsOpen: setIsOpen }),
        React.createElement('nav', { className: 'fixed top-0 left-0 w-full p-4 md:p-6 flex justify-between items-center z-[100] text-white pointer-events-none transition-all duration-300 backdrop-blur-md bg-black border-b border-white/5', style: { backgroundColor: '#000' } },
          React.createElement('div', { className: 'flex items-center gap-3 pointer-events-auto' },
            React.createElement('img', { src: 'logo.png', alt: 'BJ', className: 'h-8 md:h-10 opacity-90' }),
            React.createElement('div', { className: 'flex flex-col' },
              React.createElement('span', { className: 'font-display font-bold text-xs md:text-sm uppercase tracking-wider' }, 'BJ Media Works')
            )
          ),
          React.createElement('div', { className: 'hidden md:flex gap-8 font-sans text-xs tracking-[0.2em] font-medium pointer-events-auto' },
            links.map(function (link, i) {
              return React.createElement('a', { key: i, href: link.href, className: 'hover:text-brand-gold transition-colors' }, link.name);
            })
          ),
          React.createElement('button', {
            onClick: function onClick() { return setIsOpen(true); },
            className: 'md:hidden text-white p-2 pointer-events-auto'
          }, React.createElement('i', { className: 'fa-solid fa-bars text-2xl' }))
        )
      );
    }

    window.__reactServiceNav = true;
    var root = document.createElement('div');
    root.id = 'service-pages-react-root';
    document.body.insertBefore(root, document.body.firstChild);
    if (ReactDOM.createRoot) {
      ReactDOM.createRoot(root).render(React.createElement(ServiceHeader));
    } else {
      ReactDOM.render(React.createElement(ServiceHeader), root);
    }
  } catch (error) {
    console.error('service-pages-react.umd.js failed:', error);
  }
})();
