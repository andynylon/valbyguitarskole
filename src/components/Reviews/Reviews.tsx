import { useText } from "@/context/ContentContext"
import "./Reviews.scss"

function Star() {
  return (
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path
        fill="currentColor"
        d="M12 2.4 14.9 8.7l6.8.6-5.1 4.4 1.6 6.6L12 16.8 5.8 20.3l1.6-6.6L2.3 9.3l6.8-.6L12 2.4Z"
      />
    </svg>
  )
}

export function Reviews() {
  const { content, tx } = useText()
  const reviews = content.reviews
  const entries = reviews.entries.filter((entry) => entry.name.trim() !== "")

  if (entries.length === 0) return null

  return (
    <section className="reviews section" id="anbefalinger">
      <div className="section-heading">
        <p className="eyebrow">{tx(reviews.eyebrow)}</p>
        <h2>
          {tx(reviews.titleLine1)}
          <br />
          <em>{tx(reviews.titleLine2)}</em>
        </h2>
      </div>
      <div className="reviews-grid">
        {entries.map((entry) => {
          const quote = tx(entry.quote).trim()
          const date = tx(entry.date).trim()
          const stars = Math.max(0, Math.min(5, entry.stars))

          return (
            <article className="review-card" key={entry.name}>
              <h3>{entry.name}</h3>
              {quote ? (
                <blockquote>
                  <p>{quote}</p>
                </blockquote>
              ) : null}
              <div className="review-meta">
                <p className="review-by">{entry.reviewer}</p>
                {date ? <p className="review-date">{date}</p> : null}
                <span className="review-stars" role="img" aria-label={tx(reviews.starsAria)}>
                  {Array.from({ length: stars }, (_, index) => (
                    <Star key={index} />
                  ))}
                </span>
              </div>
            </article>
          )
        })}
      </div>
    </section>
  )
}
