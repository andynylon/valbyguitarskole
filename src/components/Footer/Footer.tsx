import { useBooking } from "@/context/BookingContext"
import { useText } from "@/context/ContentContext"
import { Logo } from "@/components/Logo/Logo"
import "./Footer.scss"

export function Footer() {
  const { content, tx } = useText()
  const { openNewsletter } = useBooking()
  const footer = content.footer
  const phoneHref = `tel:${footer.phone.replace(/[^\d+]/g, "")}`

  return (
    <footer>
      <div className="footer-brand">
        <Logo onDark />
      </div>
      <div>
        <p className="footer-label">{tx(footer.findUs)}</p>
        <p>
          {footer.address1}
          <br />
          {footer.address2}
        </p>
        <p className="footer-home-note">{tx(footer.homeNote)}</p>
      </div>
      <div>
        <p className="footer-label">{tx(footer.contact)}</p>
        <a href={`mailto:${footer.email}`}>{footer.email}</a>
        <a href={phoneHref}>{footer.phone}</a>
      </div>
      <div>
        <p className="footer-label">{tx(footer.follow)}</p>
        <a href="https://www.instagram.com/valbyguitarskole/" target="_blank" rel="noopener noreferrer">
          Instagram
        </a>
        <a href="https://www.facebook.com/profile.php?id=61596442828243" target="_blank" rel="noopener noreferrer">
          Facebook
        </a>
        <button className="button button-light button-small footer-newsletter" onClick={openNewsletter}>
          {tx(content.newsletter.button)}
        </button>
      </div>
      <p className="copyright">© 2026 Valby Guitarskole</p>
    </footer>
  )
}
