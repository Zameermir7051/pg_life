(function () {
  const { useState, useEffect, createElement: h } = React;

  function ShortlistApp() {
    const initial = Array.isArray(window.__INITIAL_SHORTLIST__) ? window.__INITIAL_SHORTLIST__ : null;
    const [items, setItems] = useState(initial || []);
    const [loading, setLoading] = useState(initial === null);
    const [removingId, setRemovingId] = useState(null);

    useEffect(() => {
      if (initial !== null) return;
      fetch("api/get_shortlist.php", { headers: { "X-Requested-With": "XMLHttpRequest" } })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) setItems(data.properties || []);
        })
        .finally(() => setLoading(false));
    }, []);

    const handleRemove = async (propertyId) => {
      setRemovingId(propertyId);
      try {
        const res = await fetch("api/toggle_interest.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
          },
          body: new URLSearchParams({ property_id: propertyId })
        });
        const data = await res.json();
        if (data.success) {
          setItems((prev) => prev.filter((item) => item.id !== propertyId));
          window.PGLife.updateNavbarShortlistCount(data.shortlist_total);
          window.PGLife.showToast(data.message, "secondary");
        }
      } finally {
        setRemovingId(null);
      }
    };

    if (loading) {
      return h(
        "div",
        { className: "row g-4" },
        [1, 2].map((n) => h("div", { key: n, className: "col-md-6 col-lg-4" }, h("div", { className: "skeleton-card" })))
      );
    }

    if (items.length === 0) {
      return h(
        "div",
        { className: "text-center py-5 bg-light rounded-4" },
        h("i", { className: "bi bi-heart fs-1 text-muted" }),
        h("h5", { className: "fw-bold mt-2" }, "Your shortlist is empty"),
        h("p", { className: "text-muted small mb-3" }, "Explore PGs and tap the heart icon to save your favorite options."),
        h("a", { href: "property_list.php", className: "btn btn-primary btn-sm" }, "Explore PGs")
      );
    }

    return h(
      "div",
      { className: "row g-4" },
      items.map((prop) =>
        h(
          "div",
          { key: prop.id, className: "col-md-6 col-lg-4" },
          h(
            "div",
            { className: "card property-card h-100 border-0 shadow-sm overflow-hidden" },
            h("img", {
              src: (prop.image_url || "").replace("w=900&q=80", "w=520&q=70"),
              className: "card-img-top property-img",
              alt: prop.name,
              loading: "lazy"
            }),
            h(
              "div",
              { className: "card-body d-flex flex-column" },
              h(
                "div",
                { className: "d-flex justify-content-between align-items-center mb-1" },
                h("span", { className: "small text-primary fw-semibold" }, prop.city),
                h(
                  "span",
                  { className: "badge bg-warning-subtle text-dark" },
                  h("i", { className: "bi bi-star-fill text-warning me-1" }),
                  Number(prop.rating).toFixed(1)
                )
              ),
              h("h5", { className: "fw-bold mb-1" }, prop.name),
              h("p", { className: "text-muted small mb-3 flex-grow-1" }, prop.address),
              h(
                "div",
                { className: "d-flex justify-content-between align-items-center pt-3 border-top" },
                h("span", { className: "fw-bold" }, `₹${Number(prop.price).toLocaleString("en-IN")}/mo`),
                h(
                  "div",
                  { className: "d-flex gap-2" },
                  h(
                    "button",
                    {
                      className: "btn btn-outline-danger btn-sm",
                      title: "Remove from shortlist",
                      disabled: removingId === prop.id,
                      onClick: () => handleRemove(prop.id)
                    },
                    removingId === prop.id ? "..." : h("i", { className: "bi bi-trash" })
                  ),
                  h("a", { href: `property_detail.php?id=${prop.id}`, className: "btn btn-primary btn-sm" }, "View")
                )
              )
            )
          )
        )
      )
    );
  }

  const shortlistRoot = document.getElementById("react-shortlist-root");
  if (shortlistRoot) {
    ReactDOM.createRoot(shortlistRoot).render(h(ShortlistApp));
  }
})();
